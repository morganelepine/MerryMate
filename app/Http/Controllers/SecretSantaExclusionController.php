<?php

namespace App\Http\Controllers;

use App\Models\SecretSanta;
use App\Models\SecretSantaExclusion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SecretSantaExclusionController extends Controller
{
    public function store(Request $request, SecretSanta $secretSanta): RedirectResponse
    {
        $this->authorize('manage', $secretSanta);

        $participant = Rule::exists('secret_santa_participants', 'id')
            ->where('secret_santa_id', $secretSanta->id);

        $validated = $request->validate([
            'giver_id' => ['required', 'integer', $participant],
            'receiver_id' => ['required', 'integer', 'different:giver_id', $participant],
            'both_ways' => 'boolean',
        ], [
            'receiver_id.different' => 'Choisis deux personnes différentes.',
        ]);

        $secretSanta->exclusions()->firstOrCreate([
            'giver_id' => $validated['giver_id'],
            'receiver_id' => $validated['receiver_id'],
        ]);
        if ($request->boolean('both_ways')) {
            $secretSanta->exclusions()->firstOrCreate([
                'giver_id' => $validated['receiver_id'],
                'receiver_id' => $validated['giver_id'],
            ]);
        }

        return back();
    }

    /**
     * A two-way exclusion is shown as one row: both_ways removes its reverse too.
     */
    public function destroy(Request $request, SecretSanta $secretSanta, SecretSantaExclusion $exclusion): RedirectResponse
    {
        $this->authorize('manage', $secretSanta);

        if ($request->boolean('both_ways')) {
            $secretSanta->exclusions()
                ->where('giver_id', $exclusion->receiver_id)
                ->where('receiver_id', $exclusion->giver_id)
                ->delete();
        }
        $exclusion->delete();

        return back();
    }
}
