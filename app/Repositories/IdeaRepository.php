<?php

namespace App\Repositories;

use App\Models\Idea;
use App\Models\MultipleIdea;
use App\Support\GuestIdentity;
use Illuminate\Support\Facades\Auth;

class IdeaRepository
{
    // The owner must not find out what was taken, not even in the page's data: no status, buyer or dates.
    private const OWNER_COLUMNS = [
        'id', 'idea', 'brand', 'link', 'details', 'price', 'favorite', 'is_multiple',
        'promo', 'promo_price', 'promo_end_date',
    ];

    public function getIdeasForOwner(int $listId)
    {
        return $this->getIdeasByStatus($listId, ['available', 'reserved', 'purchased'], self::OWNER_COLUMNS);
    }

    public function getUnavailableIdeasByStatus(int $listId, string $status)
    {
        $singleIdeas = Idea::where('list_id', $listId)
            ->where('status', $status)
            ->orderByDesc('updated_at')
            ->get()
            ->map(function ($idea) {
                $idea->is_mine = GuestIdentity::owns($idea);
                return $idea;
            });

        $multipleIdeas = MultipleIdea::with('idea')
            ->whereHas('idea', function ($query) use ($listId) {
                $query->where('list_id', $listId)->where('status', '!=', 'archived');
            })
            ->where('status', $status)
            ->orderByDesc('updated_at')
            ->get()
            ->map(function ($multipleIdea) {
                // Format "fake" idea
                return [
                    'id' => $multipleIdea->id,
                    'idea' => $multipleIdea->idea->idea,
                    'brand' => $multipleIdea->idea->brand,
                    'details' => $multipleIdea->idea->details,
                    'link' => $multipleIdea->idea->link,
                    'favorite' => $multipleIdea->idea->favorite,
                    'status_user' => $multipleIdea->status_user,
                    'status_user_id' => $multipleIdea->status_user_id,
                    'updated_at' => $multipleIdea->updated_at,
                    'status' => $multipleIdea->status,
                    'is_multiple' => 1,
                    'choice' => $multipleIdea->choice,
                    'is_mine' => GuestIdentity::owns($multipleIdea),
                ];
            });

        return $singleIdeas->concat($multipleIdeas);
    }

    public function getIdeasByStatus(int $listId, array $status, array $columns = ['*'])
    {
        return Idea::where('list_id', $listId)
            ->whereIn('status', $status)
            ->orderBy('brand')
            ->orderByDesc('favorite')
            ->orderBy('price')
            ->orderBy('idea')
            ->get($columns);
    }

    public function updateIdea(Idea $idea, string $status, string $statusUser): void
    {
        $idea->status = $status;
        $idea->status_user = $statusUser;
        $idea->status_user_id = $status === 'available' ? null : Auth::id();
        $idea->status_guest_token = $status === 'available' ? null : GuestIdentity::current();
        $idea->paid_price = $this->paidPrice($idea, $status, $idea);
        $idea->save();
    }

    public function updateMultipleIdea(MultipleIdea $multipleIdea, string $status, ?string $choice = null): void
    {
        $multipleIdea->status = $status;
        $multipleIdea->choice = $choice;
        $multipleIdea->paid_price = $this->paidPrice($multipleIdea, $status, $multipleIdea->idea);
        $multipleIdea->save();
    }

    /**
     * Frozen at purchase: the promo may end, or the owner change the price, afterwards.
     * A price the buyer corrected in the budget while it was reserved is kept.
     */
    private function paidPrice(Idea|MultipleIdea $purchase, string $status, Idea $idea): ?float
    {
        return match ($status) {
            'available' => null,
            'purchased' => $purchase->paid_price ?? $idea->currentPrice(),
            default => $purchase->paid_price,
        };
    }
}
