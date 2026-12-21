<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\SystemNotification;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $employee = $user->employee;
        if (! $employee) {
            abort(403);
        }
        $employee->load('shift');

        return view('employee.profile.index', compact('user', 'employee'));
    }

    public function update(Request $request)
    {
        $user = auth()->user();
        $employee = $user->employee;
        if (! $employee) {
            abort(403);
        }

        $validated = $request->validate([
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_profile_photo' => 'nullable|boolean',
            'current_password' => ['nullable', 'required_with:new_password', 'string'],
            'new_password' => ['nullable', 'string', Password::defaults(), 'confirmed'],
        ], [
            'new_password.min' => 'The new password must be at least 12 characters.',
            'new_password.letters' => 'The new password must contain at least one letter.',
            'new_password.numbers' => 'The new password must contain at least one number.',
            'new_password.confirmed' => 'The password confirmation does not match.',
        ]);

        if ($request->boolean('remove_profile_photo')) {
            if ($employee->profile_photo && file_exists(public_path('uploads/'.$employee->profile_photo))) {
                @unlink(public_path('uploads/'.$employee->profile_photo));
            }
            $employee->update(['profile_photo' => null]);
            $user->update(['avatar' => null]);
        } elseif ($request->hasFile('profile_photo')) {
            if ($employee->profile_photo && file_exists(public_path('uploads/'.$employee->profile_photo))) {
                @unlink(public_path('uploads/'.$employee->profile_photo));
            }
            $file = $request->file('profile_photo');
            $filename = time().'_'.Str::random(12).'.'.$file->extension();
            $file->move(public_path('uploads'), $filename);
            $employee->update(['profile_photo' => $filename]);
            $user->update(['avatar' => $filename]);
        }

        if (! empty($validated['new_password'])) {
            if (! Hash::check($validated['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'The current password provided is incorrect.']);
            }

            if (Hash::check($validated['new_password'], $user->password)) {
                return back()->withErrors(['new_password' => 'The new password must be different from your current password.']);
            }

            $user->forceFill([
                'password' => Hash::make($validated['new_password']),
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

            // Audit log without exposing password
            Log::info("Audit log: User [ID: {$user->id}, Employee: {$employee->employee_id}] successfully changed their account password.");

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
        }

        $user->update(['phone' => $validated['phone'] ?? null]);
        $employee->update([
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);

        return back()->with('success', 'Profile and security settings updated successfully.');
    }

    public function removePhoto()
    {
        $user = auth()->user();
        $employee = $user->employee;
        if (! $employee) {
            abort(403);
        }

        if ($employee->profile_photo && file_exists(public_path('uploads/'.$employee->profile_photo))) {
            @unlink(public_path('uploads/'.$employee->profile_photo));
        }

        $employee->update(['profile_photo' => null]);
        $user->update(['avatar' => null]);

        return back()->with('success', 'Profile photo removed successfully. Default initials avatar restored.');
    }
}
