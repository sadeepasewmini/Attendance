<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Profile\PasswordOtpController;
use App\Http\Requests\Profile\UpdateEmailRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\SystemNotification;
use App\Notifications\EmailChangedNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
     */
    public function updateEmail(UpdateEmailRequest $request): RedirectResponse
    {
        $user = $request->user();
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
     * Update Section C: Password & Session Management (Requires Email OTP verification).
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var PasswordOtpController $otpController */
        $otpController = app(PasswordOtpController::class);

        if ($request->filled('otp')) {
            $result = $otpController->verifyOtp($request);
            if ($result instanceof RedirectResponse) {
                return $result;
            }

            return back()->with('success', 'Password updated successfully.');
        }

        // If credentials are submitted without OTP, route through sendOtp step
        if ($request->filled('current_password') || $request->filled('new_password') || $request->filled('password')) {
            $result = $otpController->sendOtp($request);
            if ($result instanceof RedirectResponse) {
                return $result;
            }
        }

        return back()->withErrors([
            'otp' => 'Password changes require email OTP verification. Please request a verification code.',
        ])->with('error', 'Password changes require email OTP verification. Please request a verification code.');
    }
}
