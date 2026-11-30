<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $query = Staff::with('user')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            })->orWhere('staff_code', 'like', "%{$search}%")
                ->orWhere('designation', 'like', "%{$search}%");
        }

        $staffList = $query->paginate(10)->withQueryString();

        return view('admin.staff.index', compact('staffList'));
    }

    public function create()
    {
        return view('admin.staff.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:191|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:50',
            'staff_code' => 'required|string|max:50|unique:staff,staff_code',
            'designation' => 'required|string|max:100',
            'status' => 'required|in:active,inactive,suspended',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $photoPath = null;
            if ($request->hasFile('avatar')) {
                $file = $request->file('avatar');
                $filename = time().'_'.Str::random(12).'.'.$file->extension();
                $file->move(public_path('uploads'), $filename);
                $photoPath = $filename;
            }

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'staff',
                'phone' => $validated['phone'] ?? null,
                'avatar' => $photoPath,
                'status' => $validated['status'],
            ]);

            Staff::create([
                'user_id' => $user->id,
                'staff_code' => $validated['staff_code'],
                'phone' => $validated['phone'] ?? null,
                'designation' => $validated['designation'],
            ]);
        });

        return redirect()->route('admin.staff.index')->with('success', 'Staff account created successfully.');
    }

    public function show(Staff $staff)
    {
        return redirect()->route('admin.staff.edit', $staff);
    }

    public function edit(Staff $staff)
    {
        $staff->load('user');

        return view('admin.staff.edit', compact('staff'));
    }

    public function update(Request $request, Staff $staff)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:191|unique:users,email,'.$staff->user_id,
            'password' => 'nullable|string|min:6',
            'phone' => 'nullable|string|max:50',
            'staff_code' => 'required|string|max:50|unique:staff,staff_code,'.$staff->id,
            'designation' => 'required|string|max:100',
            'status' => 'required|in:active,inactive,suspended',
            'avatar' => 'nullable|image|max:2048',
            'remove_avatar' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($validated, $request, $staff) {
            $photoPath = $staff->user->avatar;
            if ($request->boolean('remove_avatar')) {
                if ($photoPath && file_exists(public_path('uploads/'.$photoPath))) {
                    @unlink(public_path('uploads/'.$photoPath));
                }
                $photoPath = null;
            } elseif ($request->hasFile('avatar')) {
                if ($photoPath && file_exists(public_path('uploads/'.$photoPath))) {
                    @unlink(public_path('uploads/'.$photoPath));
                }
                $file = $request->file('avatar');
                $filename = time().'_'.Str::random(12).'.'.$file->extension();
                $file->move(public_path('uploads'), $filename);
                $photoPath = $filename;
            }

            $userData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'avatar' => $photoPath,
                'status' => $validated['status'],
            ];

            if (! empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $staff->user->update($userData);

            $staff->update([
                'staff_code' => $validated['staff_code'],
                'phone' => $validated['phone'] ?? null,
                'designation' => $validated['designation'],
            ]);
        });

        return redirect()->route('admin.staff.index')->with('success', 'Staff account updated successfully.');
    }

    public function removeAvatar(Staff $staff)
    {
        if ($staff->user && $staff->user->avatar && file_exists(public_path('uploads/'.$staff->user->avatar))) {
            @unlink(public_path('uploads/'.$staff->user->avatar));
        }

        if ($staff->user) {
            $staff->user->update(['avatar' => null]);
        }

        return back()->with('success', 'Staff avatar removed successfully.');
    }

    public function destroy(Staff $staff)
    {
        DB::transaction(function () use ($staff) {
            if ($staff->user && $staff->user->avatar && file_exists(public_path('uploads/'.$staff->user->avatar))) {
                @unlink(public_path('uploads/'.$staff->user->avatar));
            }
            $user = $staff->user;
            $staff->delete();
            if ($user) {
                $user->delete();
            }
        });

        return redirect()->route('admin.staff.index')->with('success', 'Staff account deleted successfully.');
    }
}
