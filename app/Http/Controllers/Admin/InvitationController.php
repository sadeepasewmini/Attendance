<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInvitationRequest;
use App\Models\UserInvitation;
use App\Notifications\UserInvitationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class InvitationController extends Controller
{
    /**
     * Issue a secure, expiring invitation to a new user.
     */
    public function store(StoreInvitationRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $days = (int) ($validated['expires_in_days'] ?? 7);

        // Generate cryptographically secure token
        $rawToken = Str::random(48);
        $tokenHash = hash('sha256', $rawToken);

        // Revoke any existing pending invitations for this email to avoid duplicates
        UserInvitation::where('email', $validated['email'])
            ->where('status', 'pending')
            ->update(['status' => 'revoked']);

        $invitation = UserInvitation::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'employee_id' => $validated['employee_id'] ?? null,
            'invited_by' => auth()->id(),
            'token_hash' => $tokenHash,
            'status' => 'pending',
            'expires_at' => now()->addDays($days),
        ]);

        try {
            Notification::route('mail', $invitation->email)
                ->notify(new UserInvitationNotification($invitation, $rawToken));
        } catch (\Throwable $e) {
            Log::warning("Invitation email delivery failed for {$invitation->email}: ".$e->getMessage());
        }

        return redirect()->route('admin.users.index', ['tab' => 'invitations'])
            ->with('success', "Invitation issued successfully to {$invitation->name} ({$invitation->email}). The link is valid for {$days} days.");
    }

    /**
     * Resend an invitation with a fresh, secure single-use token and renewed expiration.
     */
    public function resend(UserInvitation $invitation): RedirectResponse
    {
        if ($invitation->status === 'accepted') {
            return back()->withErrors([
                'error' => 'This invitation has already been accepted and the account is active.',
            ]);
        }

        $rawToken = Str::random(48);
        $tokenHash = hash('sha256', $rawToken);

        $invitation->update([
            'token_hash' => $tokenHash,
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        try {
            Notification::route('mail', $invitation->email)
                ->notify(new UserInvitationNotification($invitation, $rawToken));
        } catch (\Throwable $e) {
            Log::warning("Resend invitation delivery failed for {$invitation->email}: ".$e->getMessage());
        }

        return back()->with('success', "A fresh invitation link was dispatched to {$invitation->email} (valid for 7 days).");
    }

    /**
     * Revoke a pending invitation.
     */
    public function revoke(UserInvitation $invitation): RedirectResponse
    {
        if ($invitation->status === 'accepted') {
            return back()->withErrors([
                'error' => 'Accepted invitations cannot be revoked. Please deactivate the user account directly.',
            ]);
        }

        $invitation->update(['status' => 'revoked']);

        return back()->with('success', "Invitation for {$invitation->email} has been revoked.");
    }
}
