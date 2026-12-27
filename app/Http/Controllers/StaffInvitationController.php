<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/** Opened from the invitation email: new staff create their own password here. */
class StaffInvitationController extends Controller
{
    public function show(Request $request, User $user, string $hash)
    {
        if (! $this->isValid($request, $user, $hash)) {
            return response()->view('staff.invitation-invalid', status: 403);
        }

        return view('staff.invitation', ['member' => $user]);
    }

    public function store(Request $request, User $user, string $hash)
    {
        if (! $this->isValid($request, $user, $hash)) {
            return response()->view('staff.invitation-invalid', status: 403);
        }

        $data = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        // Opening the link proves that the email address is theirs
        $user->forceFill(['password' => $data['password'], 'email_verified_at' => now()])->save();

        // The admin may still be logged in on this browser
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withInput(['email' => $user->email])
            ->with('status', 'Your password is ready. Log in to start.');
    }

    /** The link must be unchanged, not expired, sent to the current email and not used yet. */
    private function isValid(Request $request, User $user, string $hash): bool
    {
        return $request->hasValidSignature()
            && hash_equals(sha1($user->email), $hash)
            && $user->isInvited()
            && ! $user->isSuspended();
    }
}
