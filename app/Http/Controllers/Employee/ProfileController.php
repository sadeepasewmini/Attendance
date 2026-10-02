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
            'current_password' => 'nullable|required_with:new_password',
            'new_password' => 'nullable|min:6|confirmed',
        ]);

        if (! empty($validated['new_password'])) {
            if (! Hash::check($validated['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'Current password does not match our records.']);
            }
            $user->update(['password' => Hash::make($validated['new_password'])]);
        }

        $user->update(['phone' => $validated['phone'] ?? null]);
        $employee->update([
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);

        return back()->with('success', 'Profile updated successfully.');
    }
}
