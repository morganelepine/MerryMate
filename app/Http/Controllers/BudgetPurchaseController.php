<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesListAccess;
use App\Models\Idea;
use App\Models\MultipleIdea;
use App\Support\BudgetOccasion;
use App\Support\BudgetShare;
use App\Support\Price;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Buyer-only budget settings of a MerryMate purchase: the occasion guessed from the date,
 * the price actually paid (missing from the list, or shipping on top) and how it was shared.
 */
class BudgetPurchaseController extends Controller
{
    use AuthorizesListAccess;

    public function updateIdea(Request $request, Idea $idea): RedirectResponse
    {
        return $this->updatePurchase($request, $idea);
    }

    public function updateMultipleIdea(Request $request, MultipleIdea $multipleIdea): RedirectResponse
    {
        return $this->updatePurchase($request, $multipleIdea);
    }

    private function updatePurchase(Request $request, Idea|MultipleIdea $purchase): RedirectResponse
    {
        $this->authorizeStatusOwner($purchase);

        Price::normalize($request, ['paid_price']);
        // Each setting is sent on its own; an empty price falls back on the list's one.
        $validated = $request->validate([
            'occasion' => ['sometimes', 'required', Rule::in(BudgetOccasion::VALUES)],
            'paid_price' => 'sometimes|'.Price::RULE,
            ...BudgetShare::rules(),
        ]);

        if (array_key_exists('occasion', $validated)) {
            $purchase->budget_occasion = $validated['occasion'];
        }
        if (array_key_exists('paid_price', $validated)) {
            $purchase->paid_price = $validated['paid_price'];
        }
        if (array_key_exists('share_count', $validated)) {
            $share = BudgetShare::clean($validated);
            $purchase->budget_share_count = $share['share_count'];
            $purchase->budget_shared_with = $share['shared_with'] ?? null;
        }
        $purchase->save();

        return back();
    }
}
