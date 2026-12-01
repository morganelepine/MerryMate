<?php

namespace App\Http\Controllers;

use App\Models\SecretSanta;
use App\Models\SecretSantaExclusion;
use App\Models\SecretSantaParticipant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SecretSantaExclusionController extends Controller
{
    public function store(Request $request, SecretSanta $secretSanta): RedirectResponse
    {
        $this->authorize('manage', $secretSanta);

        $participant = Rule::exists('secret_santa_participants', 'id')
            ->where('secret_santa_id', $secretSanta->id)
            ->whereNot('status', SecretSantaParticipant::STATUS_DECLINED);

        $validated = $request->validate([
            'giver_id' => ['required', 'integer', $participant],
            'receiver_id' => ['required', 'integer', 'different:giver_id', $participant],
        ], [
            'receiver_id.different' => 'Choisis deux personnes différentes.',
        ]);

        $secretSanta->exclusions()->firstOrCreate($validated);

        return back();
    }

    public function destroy(SecretSanta $secretSanta, SecretSantaExclusion $exclusion): RedirectResponse
    {
        $this->authorize('manage', $secretSanta);

        $exclusion->delete();

        return back();
    }
}
