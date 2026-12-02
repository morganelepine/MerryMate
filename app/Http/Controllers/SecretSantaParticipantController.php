<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\NotifiesAfterResponse;
use App\Models\SecretSanta;
use App\Models\SecretSantaParticipant;
use App\Models\User;
use App\Notifications\NotifySecretSantaInvitation;
use App\Services\SecretSantaDrawer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SecretSantaParticipantController extends Controller
{
    use NotifiesAfterResponse;

    /**
     * The organizer picks people among the owners of the lists they follow.
     */
    public function store(Request $request, SecretSanta $secretSanta): RedirectResponse
    {
        $this->authorize('manage', $secretSanta);

        $validated = $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => ['integer', Rule::in($secretSanta->invitableUsers()->pluck('id'))],
        ]);
        $this->ensureRoomFor($secretSanta, count($validated['user_ids']), 'user_ids');

        foreach ($validated['user_ids'] as $userId) {
            // Someone who declined earlier can be invited again.
            $secretSanta->participants()->updateOrCreate(
                ['user_id' => $userId],
                ['status' => SecretSantaParticipant::STATUS_INVITED],
            );
        }
        $secretSanta->load('organizer');
        $this->notifyAfterResponse(
            User::whereIn('id', $validated['user_ids'])->get(),
            new NotifySecretSantaInvitation($secretSanta),
        );

        return back();
    }

    public function destroy(SecretSanta $secretSanta, SecretSantaParticipant $participant): RedirectResponse
    {
        $this->authorize('manage', $secretSanta);
        abort_if($participant->user_id === $secretSanta->organizer_id, 403);

        $participant->delete();

        return back();
    }

    /**
     * Accept (sharing some lists with whoever draws you) or decline an invitation.
     */
    public function respond(Request $request, SecretSanta $secretSanta): RedirectResponse
    {
        abort_if($secretSanta->isDrawn(), 403);
        $participant = $this->participantOf($secretSanta);
        abort_if($participant->user_id === $secretSanta->organizer_id, 403);

        $accepted = $request->validate(['accept' => 'required|boolean'])['accept'];

        if (! $accepted) {
            $participant->update(['status' => SecretSantaParticipant::STATUS_DECLINED]);
            $participant->lists()->detach();

            return redirect()->route('secret-santas.index');
        }

        $listIds = $this->validatedListIds($request);
        $participant->update(['status' => SecretSantaParticipant::STATUS_ACCEPTED]);
        $participant->lists()->sync($listIds);

        return back();
    }

    /**
     * Shared lists can change at any time, even after the draw.
     */
    public function updateLists(Request $request, SecretSanta $secretSanta): RedirectResponse
    {
        $participant = $this->participantOf($secretSanta);
        abort_unless($participant->status === SecretSantaParticipant::STATUS_ACCEPTED, 403);

        $participant->lists()->sync($this->validatedListIds($request));

        return back();
    }

    public function joinPage(string $code): Response|RedirectResponse
    {
        $secretSanta = SecretSanta::where('invite_code', $code)->with('organizer:id,name')->firstOrFail();

        if (Auth::user()->can('view', $secretSanta)) {
            return redirect()->route('secret-santas.show', $secretSanta);
        }

        return Inertia::render('SecretSanta/Join', [
            'secretSanta' => [
                'name' => $secretSanta->name,
                'organizer' => $secretSanta->organizer->name,
                'budget' => $secretSanta->budget,
                'exchangeDate' => $secretSanta->exchange_date?->toDateString(),
                'isDrawn' => $secretSanta->isDrawn(),
            ],
            'code' => $code,
            'myLists' => Auth::user()->gift_lists()->where('isPrivate', false)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function join(Request $request, string $code): RedirectResponse
    {
        $secretSanta = SecretSanta::where('invite_code', $code)->firstOrFail();
        abort_if($secretSanta->isDrawn(), 403);

        $listIds = $this->validatedListIds($request);
        $isNew = ! $secretSanta->participants()->where('user_id', Auth::id())->exists();
        if ($isNew) {
            $this->ensureRoomFor($secretSanta, 1, 'list_ids');
        }

        $participant = $secretSanta->participants()->updateOrCreate(
            ['user_id' => Auth::id()],
            ['status' => SecretSantaParticipant::STATUS_ACCEPTED],
        );
        $participant->lists()->sync($listIds);

        return redirect()->route('secret-santas.show', $secretSanta);
    }

    private function participantOf(SecretSanta $secretSanta): SecretSantaParticipant
    {
        return $secretSanta->participants()->where('user_id', Auth::id())->firstOrFail();
    }

    /**
     * Only one's own shared lists: a private list only exists for its owner.
     */
    private function validatedListIds(Request $request): array
    {
        return $request->validate([
            'list_ids' => 'present|array',
            'list_ids.*' => [
                'integer',
                // Validation rules stringify their values: false would become "".
                Rule::exists('gift_lists', 'id')->where('user_id', Auth::id())->where('isPrivate', 0),
            ],
        ], [
            'list_ids.*.exists' => 'Seules tes listes partagées peuvent être choisies.',
        ])['list_ids'];
    }

    private function ensureRoomFor(SecretSanta $secretSanta, int $newcomers, string $field): void
    {
        $count = $secretSanta->participants()
            ->where('status', '!=', SecretSantaParticipant::STATUS_DECLINED)
            ->count();

        if ($count + $newcomers > SecretSantaDrawer::MAX_PARTICIPANTS) {
            throw ValidationException::withMessages([
                $field => 'Un tirage est limité à '.SecretSantaDrawer::MAX_PARTICIPANTS.' participants.',
            ]);
        }
    }
}
