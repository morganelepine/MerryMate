<?php

namespace App\Http\Controllers;

use App\Models\SecretSanta;
use App\Models\SecretSantaParticipant;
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
    /**
     * The organizer adds people among the owners of the lists they follow:
     * they take part right away, sharing no list until they pick some.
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
            $secretSanta->participants()->create(['user_id' => $userId]);
        }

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
     * Shared lists can change at any time, even after the draw.
     */
    public function updateLists(Request $request, SecretSanta $secretSanta): RedirectResponse
    {
        $this->participantOf($secretSanta)->lists()->sync($this->validatedListIds($request));

        return back();
    }

    public function reveal(SecretSanta $secretSanta): RedirectResponse
    {
        $participant = $this->participantOf($secretSanta);
        abort_unless($secretSanta->isDrawn(), 403);

        $participant->revealed_at ??= now();
        $participant->save();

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
        $participant = $secretSanta->participants()->where('user_id', Auth::id())->first();
        if (! $participant) {
            $this->ensureRoomFor($secretSanta, 1, 'list_ids');
            $participant = $secretSanta->participants()->create(['user_id' => Auth::id()]);
        }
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
        if ($secretSanta->participants()->count() + $newcomers > SecretSantaDrawer::MAX_PARTICIPANTS) {
            throw ValidationException::withMessages([
                $field => 'Un tirage est limité à '.SecretSantaDrawer::MAX_PARTICIPANTS.' participant·e·s.',
            ]);
        }
    }
}
