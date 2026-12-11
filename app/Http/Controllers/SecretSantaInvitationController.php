<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\NotifiesAfterResponse;
use App\Models\SecretSanta;
use App\Models\SecretSantaInvitation;
use App\Models\User;
use App\Notifications\NotifySecretSantaInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SecretSantaInvitationController extends Controller
{
    use NotifiesAfterResponse;

    /**
     * Anyone else is invited by e-mail, whether they have an account or not:
     * adding an existing account straight away would tell the organizer that it exists.
     */
    public function store(Request $request, SecretSanta $secretSanta): RedirectResponse
    {
        $this->authorize('manage', $secretSanta);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('secret_santa_invitations')->where('secret_santa_id', $secretSanta->id),
            ],
        ], [
            'email.unique' => 'Cette personne est déjà invitée.',
        ]);

        $alreadyIn = $secretSanta->participants()
            ->whereHas('user', fn ($query) => $query->where('email', $validated['email']))
            ->exists();
        if ($alreadyIn) {
            throw ValidationException::withMessages(['email' => 'Cette personne participe déjà.']);
        }

        $invitation = $secretSanta->invitations()->create($validated);
        // Already at hand: spares the e-mail two queries.
        $invitation->setRelation('secretSanta', $secretSanta->setRelation('organizer', $request->user()));
        $this->notifyAfterResponse(
            collect([Notification::route('mail', $invitation->email)]),
            new NotifySecretSantaInvitation($invitation),
        );

        return back();
    }

    public function destroy(SecretSanta $secretSanta, SecretSantaInvitation $invitation): RedirectResponse
    {
        $this->authorize('manage', $secretSanta);

        $invitation->delete();

        return back();
    }

    /**
     * The link of the invitation e-mail: signs the person up (or in), then brings them to the join page.
     */
    public function accept(string $token): RedirectResponse
    {
        $invitation = SecretSantaInvitation::where('token', $token)->with('secretSanta:id,invite_code')->firstOrFail();
        $joinUrl = route('secret-santas.join', $invitation->secretSanta->invite_code);

        if (Auth::check()) {
            return redirect($joinUrl);
        }

        redirect()->setIntendedUrl($joinUrl);

        return User::where('email', $invitation->email)->exists()
            ? redirect()->route('login')
            : redirect()->route('register', ['name' => $invitation->name, 'email' => $invitation->email]);
    }
}
