<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateEmailRequest;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\SystemNotification;
use App\Notifications\EmailChangedNotification;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the authenticated user's profile and account settings page.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $user->load(['employee.shift', 'staff']);

        return view('profile.edit', [
            'user' => $user,
            'employee' => $user->employee,
            'staff' => $user->staff,
        ]);
    }

    /**
     * Update Section A: Personal Information.
     */
    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        // Handle Avatar / Profile Photo upload
        if ($request->hasFile('avatar')) {
            if ($user->avatar && file_exists(public_path('uploads/'.$user->avatar))) {
                @unlink(public_path('uploads/'.$user->avatar));
            }

            $file = $request->file('avatar');
            $filename = time().'_'.Str::random(8).'.'.$file->getClientOriginalExtension();
            $file->move(public_path('uploads'), $filename);

            $user->avatar = $filename;
            if ($user->employee) {
                $user->employee->update(['profile_photo' => $filename]);
            }
        }

        $user->name = $validated['name'];
        $user->phone = $validated['phone'] ?? null;
        $user->save();

        if ($user->employee) {
            $user->employee->update([
                'full_name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? $user->employee->address,
            ]);
        }

        if ($user->staff) {
            $user->staff->update([
                'phone' => $validated['phone'] ?? null,
            ]);
        }

        return back()->with('status', 'profile-updated')
            ->with('success', 'Personal profile information updated successfully.');
    }

    /**
     * Remove custom profile photo and revert to default initials avatar.
     */
    public function removePhoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar && file_exists(public_path('uploads/'.$user->avatar))) {
            @unlink(public_path('uploads/'.$user->avatar));
        }

        if ($user->employee && $user->employee->profile_photo && file_exists(public_path('uploads/'.$user->employee->profile_photo))) {
            @unlink(public_path('uploads/'.$user->employee->profile_photo));
        }

        $user->avatar = null;
        $user->save();

        if ($user->employee) {
            $user->employee->update(['profile_photo' => null]);
        }

        return back()->with('status', 'photo-removed')
            ->with('success', 'Profile photo removed successfully. Default initials avatar restored.');
    }

    /**
     * Update Section B: Email Address.
     * Only System Admin is authorized to change email addresses.
     */
    public function updateEmail(UpdateEmailRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Enforce backend restriction: Only System Admin can change email addresses
        if ($user->role !== 'admin') {
            abort(403, 'Your registered email address can only be changed by the System Admin. Please contact the System Admin if you need to update it.');
        }

        $oldEmail = $user->email;
        $newEmail = $request->validated('email');

        // Update email and reset verification status if applicable
        $user->email = $newEmail;
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($user instanceof MustVerifyEmail) {
            $user->sendEmailVerificationNotification();
        }

        $user->save();

        // Synchronize with employee record if user is an employee
        if ($user->employee) {
            $user->employee->update(['email' => $newEmail]);
        }

        // Synchronize with staff record if user has a staff record
        if ($user->staff) {
            $user->staff->update(['email' => $newEmail]);
        }

        // Record email change in audit log
        Log::info("Audit log: System Admin [ID: {$user->id}, Name: {$user->name}] changed own email address from {$oldEmail} to {$newEmail}.");

        // In-App Security Notification
        SystemNotification::create([
            'user_id' => $user->id,
            'type' => 'security_email_changed',
            'title' => 'Email Address Updated',
            'message' => "Your account email address was changed from {$oldEmail} to {$newEmail}.",
            'icon' => 'shield-alert',
            'is_read' => false,
        ]);

        // Email Security Notifications to both old and new addresses
        try {
            Notification::route('mail', $oldEmail)->notify(new EmailChangedNotification($oldEmail, $newEmail));
            $user->notify(new EmailChangedNotification($oldEmail, $newEmail));
        } catch (\Throwable $e) {
            Log::warning('Email security notification failed: '.$e->getMessage());
        }

        $message = 'Your email address has been updated successfully to '.$newEmail.'.';
        if ($user instanceof MustVerifyEmail) {
            $message .= ' A verification link has been sent to your new email address.';
        }

        return back()->with('status', 'email-updated')->with('success', $message);
    }

    /**
     * Update Section C: Password & Session Management.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $newPassword = $request->validated('password');

        $user->forceFill([
            'password' => Hash::make($newPassword),
            'remember_token' => Str::random(60),
        ])->save();

        // Invalidate all other active sessions for this user in the database
        if ($request->hasSession()) {
            $currentSessionId = $request->session()->getId();
            try {
                DB::table('sessions')
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $currentSessionId)
                    ->delete();
            } catch (\Throwable $e) {
                Log::warning('Session invalidation failed: '.$e->getMessage());
            }
        }

        // Re-authenticate user in current session
        Auth::login($user);

        // Audit log (without recording password values)
        Log::info("Audit log: User [ID: {$user->id}, Role: {$user->role}, Email: {$user->email}] successfully changed their account password.");

        // In-App Security Notification
        SystemNotification::create([
            'user_id' => $user->id,
            'type' => 'security_password_changed',
            'title' => 'Password Changed Successfully',
            'message' => 'Your account password was updated on '.now()->format('M d, Y \a\t h:i A').'. All other active sessions have been signed out.',
            'icon' => 'key',
            'is_read' => false,
        ]);

        // Email Security Notification
        try {
            $user->notify(new PasswordChangedNotification);
        } catch (\Throwable $e) {
            Log::warning('Password security notification failed: '.$e->getMessage());
        }

        return back()->with('status', 'password-updated')
            ->with('success', 'Your password has been changed successfully. All other active sessions have been signed out for security.');
    }
}
