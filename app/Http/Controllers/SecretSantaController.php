<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\NotifiesAfterResponse;
use App\Models\GiftList;
use App\Models\SecretSanta;
use App\Models\SecretSantaParticipant;
use App\Notifications\NotifySecretSantaDrawn;
use App\Services\SecretSantaDrawer;
use App\Support\Price;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SecretSantaController extends Controller
{
    use NotifiesAfterResponse;

    private const DRAW_ERRORS = [
        'already_drawn' => 'Le tirage a déjà eu lieu.',
        'participant_count' => 'Il faut entre '.SecretSantaDrawer::MIN_PARTICIPANTS.' et '.SecretSantaDrawer::MAX_PARTICIPANTS.' participant·e·s.',
        'impossible' => 'Les exclusions rendent le tirage impossible : retires-en quelques-unes.',
    ];

    public function index(): Response
    {
        $participations = SecretSantaParticipant::where('user_id', Auth::id())
            ->with(['secretSanta' => fn ($query) => $query->withCount('participants')])
            ->latest()
            ->get();

        return Inertia::render('SecretSanta/Index', [
            'secretSantas' => $participations->map(fn (SecretSantaParticipant $participation) => [
                ...$this->summary($participation->secretSanta),
                'participantCount' => $participation->secretSanta->participants_count,
                'revealed' => $participation->revealed_at !== null,
                'isPast' => $participation->secretSanta->exchange_date?->isBefore(today()) ?? false,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $secretSanta = SecretSanta::create([
            ...$this->validated($request),
            'organizer_id' => Auth::id(),
        ]);
        $secretSanta->participants()->create(['user_id' => Auth::id()]);

        return redirect()->route('secret-santas.show', $secretSanta);
    }

    public function show(SecretSanta $secretSanta): Response
    {
        $this->authorize('view', $secretSanta);

        $user = Auth::user();
        $canManage = $user->can('manage', $secretSanta);
        $all = $secretSanta->participants()->with('user:id,name,last_name')->get();
        $me = $all->firstWhere('user_id', $user->id)?->load('lists:id')->setRelation('user', $user);

        $participants = $all
            ->sortBy(fn ($participant) => mb_strtolower($participant->user->name))
            ->values()
            ->map(fn (SecretSantaParticipant $participant) => [
                'id' => $participant->id,
                'name' => $participant->user->name,
                'last_name' => $participant->user->last_name,
                'icon' => $participant->icon,
                'isMe' => $participant->user_id === $user->id,
                // Who has looked at their result yet, never whom they drew. Null before the draw.
                'revealed' => $secretSanta->isDrawn() ? $participant->revealed_at !== null : null,
            ]);

        return Inertia::render('SecretSanta/Show', [
            'secretSanta' => [
                ...$this->summary($secretSanta),
                'organizer' => $secretSanta->organizer->name,
                'canEdit' => $user->can('update', $secretSanta),
                'canManage' => $canManage,
            ],
            'participants' => $participants,
            'me' => $me ? ['listIds' => $me->lists->pluck('id')] : null,
            'myLists' => $user->gift_lists()->where('isPrivate', false)->orderBy('name')->get(['id', 'name']),
            'receiver' => $me ? $this->receiverOf($me) : null,
            // Organizer tools: none of them reveal who drew whom.
            'exclusions' => $canManage ? $secretSanta->exclusions()->get(['id', 'giver_id', 'receiver_id']) : [],
            'invitableUsers' => $canManage ? $secretSanta->invitableUsers() : [],
            'invitations' => $canManage ? $secretSanta->invitations()->orderBy('id')->get(['id', 'name', 'email']) : [],
            'inviteUrl' => $canManage ? route('secret-santas.join', $secretSanta->invite_code) : null,
            'minParticipants' => SecretSantaDrawer::MIN_PARTICIPANTS,
        ]);
    }

    public function update(Request $request, SecretSanta $secretSanta): RedirectResponse
    {
        $this->authorize('update', $secretSanta);

        $secretSanta->update($this->validated($request, $secretSanta));

        return back();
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

        $participants = $secretSanta->participants()->with('user')->get()->pluck('user');
        $this->notifyAfterResponse($participants, new NotifySecretSantaDrawn($secretSanta));

        return back();
    }

    /**
     * The person $me drew, with the lists they share for the draw plus theirs $me already follows.
     * Null before the draw.
     */
    private function receiverOf(SecretSantaParticipant $me): ?array
    {
        $receiver = $me->receiver()->with('user:id,name,last_name')->first();

        if (! $receiver) {
            return null;
        }

        $lists = GiftList::where('user_id', $receiver->user_id)
            // A list made private after being shared is out of reach.
            ->where('isPrivate', false)
            ->where(fn ($query) => $query
                ->whereIn('id', $receiver->lists()->select('gift_lists.id'))
                ->orWhereIn('id', $me->user->followedLists()->select('gift_lists.id')))
            ->orderBy('name')
            ->get(['id', 'name']);

        return [
            'name' => $receiver->user->name,
            'last_name' => $receiver->user->last_name,
            'icon' => $receiver->icon,
            'lists' => $lists,
            'revealed' => $me->revealed_at !== null,
        ];
    }

    private function summary(SecretSanta $secretSanta): array
    {
        return [
            'id' => $secretSanta->id,
            'name' => $secretSanta->name,
            'budget' => $secretSanta->budget,
            'exchangeDate' => $secretSanta->exchange_date?->toDateString(),
            'isDrawn' => $secretSanta->isDrawn(),
            'isOrganizer' => $secretSanta->organizer_id === Auth::id(),
        ];
    }

    private function validated(Request $request, ?SecretSanta $secretSanta = null): array
    {
        Price::normalize($request, ['budget']);
        // A date already set may be in the past by now: only a new one must be upcoming.
        $dateChanged = $request->input('exchange_date') !== $secretSanta?->exchange_date?->toDateString();

        return $request->validate([
            'name' => 'required|string|max:255',
            'budget' => Price::RULE,
            'exchange_date' => ['nullable', 'date', Rule::when($dateChanged, 'after_or_equal:today')],
        ], [
            'exchange_date.after_or_equal' => 'La date d\'échange ne peut pas être déjà passée.',
        ]);
    }
}
