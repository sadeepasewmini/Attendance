<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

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
            'profile_photo' => 'nullable|image|max:2048',
            'remove_profile_photo' => 'nullable|boolean',
            'current_password' => 'nullable|required_with:new_password',
            'new_password' => 'nullable|min:6|confirmed',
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
            $filename = time().'_'.$file->getClientOriginalName();
            $file->move(public_path('uploads'), $filename);
            $employee->update(['profile_photo' => $filename]);
            $user->update(['avatar' => $filename]);
        }

        if (! empty($validated['new_password'])) {
            if (! Hash::check($validated['current_password'] ?? '', $user->password)) {
                return back()->withErrors(['current_password' => 'Current password does not match our records.']);
            }

            // Update contact details first
            $user->update(['phone' => $validated['phone'] ?? null]);
            $employee->update([
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
            ]);

            return redirect()->route('profile.edit')
                ->with('info', 'For enhanced account security, password updates require Email OTP verification. Please submit your request below to receive your 6-digit verification code.');
        }

        $user->update(['phone' => $validated['phone'] ?? null]);
        $employee->update([
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);

        return back()->with('success', 'Profile updated successfully.');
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
