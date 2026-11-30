<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $query = Employee::with(['shift', 'user'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('job_position', 'like', "%{$search}%");
            });
        }

        if ($request->filled('shift_id')) {
            $query->where('assigned_shift_id', $request->shift_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $employees = $query->paginate(12)->withQueryString();
        $shifts = Shift::where('status', 'active')->get();

        return view('admin.employees.index', compact('employees', 'shifts'));
    }

    public function create()
    {
        $shifts = Shift::where('status', 'active')->get();

        return view('admin.employees.create', compact('shifts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|string|max:50|unique:employees,employee_id',
            'full_name' => 'required|string|max:191',
            'email' => 'required|email|max:191|unique:users,email|unique:employees,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'job_position' => 'required|string|max:100',
            'joining_date' => 'required|date',
            'assigned_shift_id' => 'required|exists:shifts,id',
            'status' => 'required|in:active,inactive,suspended',
            'annual_leave_quota' => 'required|integer|min:0',
            'sick_leave_quota' => 'required|integer|min:0',
            'casual_leave_quota' => 'required|integer|min:0',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $photoPath = null;
            if ($request->hasFile('profile_photo')) {
                $file = $request->file('profile_photo');
                $filename = time().'_'.Str::random(12).'.'.$file->extension();
                $file->move(public_path('uploads'), $filename);
                $photoPath = $filename;
            }

            $user = User::create([
                'name' => $validated['full_name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'employee',
                'phone' => $validated['phone'] ?? null,
                'avatar' => $photoPath,
                'status' => $validated['status'],
            ]);

            $employee = Employee::create([
                'user_id' => $user->id,
                'employee_id' => $validated['employee_id'],
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'job_position' => $validated['job_position'],
                'joining_date' => $validated['joining_date'],
                'assigned_shift_id' => $validated['assigned_shift_id'],
                'status' => $validated['status'],
                'annual_leave_quota' => $validated['annual_leave_quota'],
                'sick_leave_quota' => $validated['sick_leave_quota'],
                'casual_leave_quota' => $validated['casual_leave_quota'],
                'profile_photo' => $photoPath,
            ]);

            EmployeeShift::create([
                'employee_id' => $employee->id,
                'shift_id' => $validated['assigned_shift_id'],
                'start_date' => $validated['joining_date'],
                'is_active' => true,
                'notes' => 'Initial shift assignment on joining',
            ]);
        });

        return redirect()->route('admin.employees.index')->with('success', 'Employee created successfully.');
    }

    public function show(Employee $employee)
    {
        $employee->load(['shift', 'user', 'shiftHistory.shift']);
        $recentAttendances = $employee->attendances()->latest('attendance_date')->take(10)->get();
        $recentLeaves = $employee->leaveRequests()->with('leaveType')->latest('start_date')->take(5)->get();
        $recentOvertimes = $employee->overtimes()->latest('date')->take(5)->get();

        return view('admin.employees.show', compact('employee', 'recentAttendances', 'recentLeaves', 'recentOvertimes'));
    }

    public function edit(Employee $employee)
    {
        $shifts = Shift::where('status', 'active')->get();

        return view('admin.employees.edit', compact('employee', 'shifts'));
    }

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'employee_id' => 'required|string|max:50|unique:employees,employee_id,'.$employee->id,
            'full_name' => 'required|string|max:191',
            'email' => 'required|email|max:191|unique:users,email,'.$employee->user_id.'|unique:employees,email,'.$employee->id,
            'password' => 'nullable|string|min:6',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'job_position' => 'required|string|max:100',
            'joining_date' => 'required|date',
            'assigned_shift_id' => 'required|exists:shifts,id',
            'status' => 'required|in:active,inactive,suspended',
            'annual_leave_quota' => 'required|integer|min:0',
            'sick_leave_quota' => 'required|integer|min:0',
            'casual_leave_quota' => 'required|integer|min:0',
            'profile_photo' => 'nullable|image|max:2048',
            'remove_profile_photo' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($validated, $request, $employee) {
            $photoPath = $employee->profile_photo;
            if ($request->boolean('remove_profile_photo')) {
                if ($photoPath && file_exists(public_path('uploads/'.$photoPath))) {
                    @unlink(public_path('uploads/'.$photoPath));
                }
                $photoPath = null;
            } elseif ($request->hasFile('profile_photo')) {
                if ($photoPath && file_exists(public_path('uploads/'.$photoPath))) {
                    @unlink(public_path('uploads/'.$photoPath));
                }
                $file = $request->file('profile_photo');
                $filename = time().'_'.Str::random(12).'.'.$file->extension();
                $file->move(public_path('uploads'), $filename);
                $photoPath = $filename;
            }

            // Check if shift changed
            $shiftChanged = ($employee->assigned_shift_id != $validated['assigned_shift_id']);

            $userUpdate = [
                'name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'avatar' => $photoPath,
                'status' => $validated['status'],
            ];
            if (! empty($validated['password'])) {
                $userUpdate['password'] = Hash::make($validated['password']);
            }
            $employee->user->update($userUpdate);

            $employee->update([
                'employee_id' => $validated['employee_id'],
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'job_position' => $validated['job_position'],
                'joining_date' => $validated['joining_date'],
                'assigned_shift_id' => $validated['assigned_shift_id'],
                'status' => $validated['status'],
                'annual_leave_quota' => $validated['annual_leave_quota'],
                'sick_leave_quota' => $validated['sick_leave_quota'],
                'casual_leave_quota' => $validated['casual_leave_quota'],
                'profile_photo' => $photoPath,
            ]);

            if ($shiftChanged) {
                EmployeeShift::where('employee_id', $employee->id)->where('is_active', true)->update([
                    'is_active' => false,
                    'end_date' => Carbon::now()->toDateString(),
                ]);

                EmployeeShift::create([
                    'employee_id' => $employee->id,
                    'shift_id' => $validated['assigned_shift_id'],
                    'start_date' => Carbon::now()->toDateString(),
                    'is_active' => true,
                    'notes' => 'Shift modified by administrator',
                ]);
            }
        });

        return redirect()->route('admin.employees.show', $employee)->with('success', 'Employee updated successfully.');
    }

    public function removePhoto(Employee $employee): RedirectResponse
    {
        if ($employee->profile_photo && file_exists(public_path('uploads/'.$employee->profile_photo))) {
            @unlink(public_path('uploads/'.$employee->profile_photo));
        }

        $employee->update(['profile_photo' => null]);
        if ($employee->user) {
            $employee->user->update(['avatar' => null]);
        }

        return back()->with('success', 'Profile photo removed successfully. Default initials avatar restored.');
    }

    public function destroy(Employee $employee)
    {
        DB::transaction(function () use ($employee) {
            if ($employee->profile_photo && file_exists(public_path('uploads/'.$employee->profile_photo))) {
                @unlink(public_path('uploads/'.$employee->profile_photo));
            }
            $user = $employee->user;
            $employee->delete();
            if ($user) {
                $user->delete();
            }
        });

        return redirect()->route('admin.employees.index')->with('success', 'Employee deleted successfully.');
    }
}
