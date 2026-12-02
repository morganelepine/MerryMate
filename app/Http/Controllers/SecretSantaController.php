<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\NotifiesAfterResponse;
use App\Models\SecretSanta;
use App\Models\SecretSantaParticipant;
use App\Notifications\NotifySecretSantaDrawn;
use App\Services\SecretSantaDrawer;
use App\Support\Price;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SecretSantaController extends Controller
{
    use NotifiesAfterResponse;

    private const DRAW_ERRORS = [
        'already_drawn' => 'Le tirage a déjà eu lieu.',
        'participant_count' => 'Il faut entre '.SecretSantaDrawer::MIN_PARTICIPANTS.' et '.SecretSantaDrawer::MAX_PARTICIPANTS.' participants ayant accepté.',
        'impossible' => 'Les exclusions rendent le tirage impossible : retire-en quelques-unes.',
    ];

    public function index(): Response
    {
        $participations = SecretSantaParticipant::where('user_id', Auth::id())
            ->where('status', '!=', SecretSantaParticipant::STATUS_DECLINED)
            ->with(['secretSanta' => fn ($query) => $query
                ->with('organizer:id,name')
                ->withCount(['participants as accepted_count' => fn ($q) => $q->accepted()]),
            ])
            ->latest()
            ->get();

        return Inertia::render('SecretSanta/Index', [
            'secretSantas' => $participations->map(fn (SecretSantaParticipant $participation) => [
                ...$this->summary($participation->secretSanta),
                'status' => $participation->status,
                'acceptedCount' => $participation->secretSanta->accepted_count,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $secretSanta = SecretSanta::create([
            ...$this->validated($request),
            'organizer_id' => Auth::id(),
        ]);
        $secretSanta->participants()->create([
            'user_id' => Auth::id(),
            'status' => SecretSantaParticipant::STATUS_ACCEPTED,
        ]);

        return redirect()->route('secret-santas.show', $secretSanta);
    }

    public function show(SecretSanta $secretSanta): Response
    {
        $this->authorize('view', $secretSanta);

        $user = Auth::user();
        $me = $secretSanta->participants()->where('user_id', $user->id)->with('lists:id')->first();
        $canManage = $user->can('manage', $secretSanta);

        $participants = $secretSanta->participants()
            ->where('status', '!=', SecretSantaParticipant::STATUS_DECLINED)
            ->with('user:id,name,last_name')
            ->get()
            ->sortBy(fn ($participant) => mb_strtolower($participant->user->name))
            ->values()
            ->map(fn (SecretSantaParticipant $participant) => [
                'id' => $participant->id,
                'name' => $participant->user->name,
                'last_name' => $participant->user->last_name,
                'status' => $participant->status,
                'icon' => $participant->icon,
                'isMe' => $participant->user_id === $user->id,
            ]);

        return Inertia::render('SecretSanta/Show', [
            'secretSanta' => [
                ...$this->summary($secretSanta),
                'canManage' => $canManage,
            ],
            'participants' => $participants,
            'me' => $me ? [
                'status' => $me->status,
                'listIds' => $me->lists->pluck('id'),
            ] : null,
            'myLists' => $user->gift_lists()->where('isPrivate', false)->orderBy('name')->get(['id', 'name']),
            'receiver' => $me ? $this->receiverOf($me) : null,
            // Organizer tools: none of them reveal who drew whom.
            'exclusions' => $canManage ? $secretSanta->exclusions()->get(['id', 'giver_id', 'receiver_id']) : [],
            'invitableUsers' => $canManage ? $secretSanta->invitableUsers() : [],
            'inviteUrl' => $canManage ? route('secret-santas.join', $secretSanta->invite_code) : null,
            'minParticipants' => SecretSantaDrawer::MIN_PARTICIPANTS,
        ]);
    }

    public function destroy(SecretSanta $secretSanta): RedirectResponse
    {
        $this->authorize('manage', $secretSanta);

        $secretSanta->delete();

        return redirect()->route('secret-santas.index');
    }

    public function draw(SecretSanta $secretSanta, SecretSantaDrawer $drawer): RedirectResponse
    {
        $this->authorize('manage', $secretSanta);

        try {
            $drawer->draw($secretSanta);
        } catch (DomainException $exception) {
            return back()->withErrors(['draw' => self::DRAW_ERRORS[$exception->getMessage()]]);
        }

        $participants = $secretSanta->participants()->accepted()->with('user')->get()->pluck('user');
        $this->notifyAfterResponse($participants, new NotifySecretSantaDrawn($secretSanta));

        return back();
    }

    /**
     * The person $me drew, with the lists they share. Null before the draw.
     */
    private function receiverOf(SecretSantaParticipant $me): ?array
    {
        $receiver = $me->receiver()->with([
            'user:id,name,last_name',
            // A list made private after being shared is out of reach.
            'lists' => fn ($query) => $query->where('isPrivate', false)->orderBy('name')->select('gift_lists.id', 'gift_lists.name'),
        ])->first();

        return $receiver ? [
            'name' => $receiver->user->name,
            'last_name' => $receiver->user->last_name,
            'icon' => $receiver->icon,
            'lists' => $receiver->lists->map->only('id', 'name'),
        ] : null;
    }

    private function summary(SecretSanta $secretSanta): array
    {
        return [
            'id' => $secretSanta->id,
            'name' => $secretSanta->name,
            'budget' => $secretSanta->budget,
            'exchangeDate' => $secretSanta->exchange_date?->toDateString(),
            'isDrawn' => $secretSanta->isDrawn(),
            'organizer' => $secretSanta->organizer->name,
            'isOrganizer' => $secretSanta->organizer_id === Auth::id(),
        ];
    }

    private function validated(Request $request): array
    {
        Price::normalize($request, ['budget']);

        return $request->validate([
            'name' => 'required|string|max:255',
            'budget' => Price::RULE,
            'exchange_date' => 'nullable|date|after_or_equal:today',
        ]);
    }
}
