<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\SystemNotification;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class InvitationAcceptanceController extends Controller
{
    /**
     * Display the invitation acceptance view.
     */
    public function show(string $token): View
    {
        $tokenHash = hash('sha256', $token);
        $invitation = UserInvitation::with('invitedBy')->where('token_hash', $tokenHash)->first();

        if (! $invitation) {
            return view('auth.invitation-invalid', [
                'message' => 'The invitation token is invalid or does not exist.',
            ]);
        }

        if ($invitation->status === 'accepted') {
            return view('auth.invitation-invalid', [
                'message' => 'This invitation has already been accepted. Please sign in with your password.',
            ]);
        }

        if ($invitation->status === 'revoked') {
            return view('auth.invitation-invalid', [
                'message' => 'This invitation was revoked by an administrator.',
            ]);
        }

        if ($invitation->isExpired()) {
            if ($invitation->status === 'pending') {
                $invitation->update(['status' => 'expired']);
            }

            return view('auth.invitation-invalid', [
                'message' => 'This invitation link expired on '.$invitation->expires_at->format('M d, Y').'. Please contact your system administrator to request a new invitation.',
            ]);
        }

        return view('auth.accept-invitation', [
            'invitation' => $invitation,
            'token' => $token,
        ]);
    }

    /**
     * Accept the invitation and provision the user account.
     */
    public function accept(Request $request, string $token): RedirectResponse|View
    {
        $tokenHash = hash('sha256', $token);
        $invitation = UserInvitation::where('token_hash', $tokenHash)->first();

        if (! $invitation || ! $invitation->isValid()) {
            return redirect()->route('login')->withErrors([
                'email' => 'This invitation is no longer valid or has expired.',
            ]);
        }

        $request->validate([
            'password' => [
                'required',
                'string',
                PasswordRule::min(12)->letters()->numbers(),
                'confirmed',
            ],
        ], [
            'password.min' => 'Your password must be at least 12 characters.',
            'password.letters' => 'Your password must contain at least one letter.',
            'password.numbers' => 'Your password must contain at least one number.',
            'password.confirmed' => 'The password confirmation does not match.',
        ]);

        $user = DB::transaction(function () use ($invitation, $request) {
            // Find existing user or create a new user account
            $existingUser = User::where('email', $invitation->email)->first();

            if ($existingUser) {
                $existingUser->forceFill([
                    'name' => $invitation->name,
                    'role' => $invitation->role,
                    'password' => Hash::make($request->input('password')),
                    'status' => 'active',
                    'email_verified_at' => now(),
                    'last_login_at' => now(),
                ])->save();

                $user = $existingUser;
            } else {
                $user = User::create([
                    'name' => $invitation->name,
                    'email' => $invitation->email,
                    'role' => $invitation->role,
                    'password' => Hash::make($request->input('password')),
                    'status' => 'active',
                    'email_verified_at' => now(),
                    'last_login_at' => now(),
                ]);
            }

            // Link existing employee record if specified
            if ($invitation->employee_id) {
                $employee = Employee::find($invitation->employee_id);
                if ($employee) {
                    $employee->update([
                        'user_id' => $user->id,
                        'email' => $user->email,
                    ]);
                }
            }

            // Mark invitation accepted
            $invitation->update([
                'status' => 'accepted',
                'accepted_at' => now(),
            ]);

            // Invalidate other pending invitations for this email
            UserInvitation::where('email', $invitation->email)
                ->where('id', '!=', $invitation->id)
                ->where('status', 'pending')
                ->update(['status' => 'revoked']);

            // Create security notification
            SystemNotification::create([
                'user_id' => $user->id,
                'type' => 'security_account_activated',
                'title' => 'Welcome to INSCRIPT Attendance',
                'message' => 'Your invitation was accepted and your account has been successfully provisioned.',
                'icon' => 'user-check',
                'is_read' => false,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return (new AuthController)->redirectBasedOnRole($user)
            ->with('success', 'Invitation accepted! Welcome to the INSCRIPT Command Center.');
    }
}
