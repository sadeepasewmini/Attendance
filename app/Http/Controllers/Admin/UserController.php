<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Employee;
use App\Models\SystemNotification;
use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\AccountStatusChangedNotification;
use App\Notifications\EmailChangedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a listing of user accounts with search and filtering.
     */
    public function index(Request $request): View
    {
        $query = User::with(['employee', 'staff'])->latest();

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($eq) use ($search) {
                        $eq->where('employee_id', 'like', "%{$search}%")
                            ->orWhere('full_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('verification')) {
            if ($request->input('verification') === 'verified') {
                $query->whereNotNull('email_verified_at');
            } elseif ($request->input('verification') === 'unverified') {
                $query->whereNull('email_verified_at');
            }
        }

        $users = $query->paginate(15)->withQueryString();

        // Invitations list for the Invitations tab/panel
        $invitationsQuery = UserInvitation::with(['invitedBy', 'employee'])->latest();
        if ($request->filled('invitation_search')) {
            $invSearch = trim($request->input('invitation_search'));
            $invitationsQuery->where(function ($q) use ($invSearch) {
                $q->where('name', 'like', "%{$invSearch}%")
                    ->orWhere('email', 'like', "%{$invSearch}%");
            });
        }
        if ($request->filled('invitation_status')) {
            $invitationsQuery->where('status', $request->input('invitation_status'));
        }
        $invitations = $invitationsQuery->paginate(10, ['*'], 'invitations_page')->withQueryString();

        // Summary counts for quick stats
        $stats = [
            'total_users' => User::count(),
            'active_users' => User::where('status', 'active')->count(),
            'admins' => User::whereIn('role', ['super_admin', 'admin'])->count(),
            'pending_invitations' => UserInvitation::where('status', 'pending')->where('expires_at', '>', now())->count(),
        ];

        $employees = Employee::orderBy('full_name')->get(['id', 'employee_id', 'full_name', 'email', 'user_id']);
        $availableRoles = auth()->user()?->isSuperAdmin()
            ? ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'staff' => 'Staff', 'employee' => 'Employee']
            : ['admin' => 'Admin', 'staff' => 'Staff', 'employee' => 'Employee'];

        return view('admin.users.index', compact('users', 'invitations', 'stats', 'employees', 'availableRoles'));
    }

    /**
     * Show the form for creating a new user account directly.
     */
    public function create(): View
    {
        $employees = Employee::orderBy('full_name')->get(['id', 'employee_id', 'full_name', 'email', 'user_id']);
        $availableRoles = auth()->user()?->isSuperAdmin()
            ? ['super_admin' => 'Super Admin', 'admin' => 'Admin', 'staff' => 'Staff', 'employee' => 'Employee']
            : ['admin' => 'Admin', 'staff' => 'Staff', 'employee' => 'Employee'];

        return view('admin.users.create', compact('employees', 'availableRoles'));
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'is_super_admin' => $validated['role'] === 'super_admin',
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'],
                'password' => Hash::make($validated['password']),
                'email_verified_at' => now(), // Admin-created accounts are verified directly
            ]);

            if (! empty($validated['employee_id'])) {
                $employee = Employee::find($validated['employee_id']);
                if ($employee) {
                    $employee->update([
                        'user_id' => $user->id,
                        'email' => $user->email,
                    ]);
                }
            }

            SystemNotification::create([
                'user_id' => $user->id,
                'type' => 'security_account_created',
                'title' => 'Account Provisioned',
                'message' => 'Your account has been provisioned by an administrator.',
                'icon' => 'user-check',
                'is_read' => false,
            ]);

            return $user;
        });

        return redirect()->route('admin.users.index')
            ->with('success', "User account for {$user->name} ({$user->email}) created successfully as {$user->role_label}.");
    }

    /**
     * Show the form for editing an existing user.
     */
    public function edit(User $user): View
    {
        $user->load(['employee', 'staff']);
        $employees = Employee::orderBy('full_name')->get(['id', 'employee_id', 'full_name', 'email', 'user_id']);
        $availableRoles = [
            'super_admin' => 'Super Admin',
            'admin' => 'Admin',
            'staff' => 'Staff',
            'employee' => 'Employee',
        ];

        return view('admin.users.edit', compact('user', 'employees', 'availableRoles'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $oldEmail = $user->email;
        $newEmail = $validated['email'];
        $emailChanged = strtolower((string) $oldEmail) !== strtolower((string) $newEmail);

        // Safeguard: Last active Super Admin lockout prevention
        if ($user->isSuperAdmin() && $user->status === 'active') {
            $isDemoting = $validated['role'] !== 'super_admin';
            $isDeactivating = $validated['status'] !== 'active';

            if ($isDemoting || $isDeactivating) {
                $activeSuperAdminCount = User::where('role', 'super_admin')
                    ->orWhere(fn ($q) => $q->where('role', 'admin')->where('is_super_admin', true))
                    ->where('status', 'active')
                    ->count();

                if ($activeSuperAdminCount <= 1) {
                    return back()->withInput()->withErrors([
                        'role' => 'Operation denied: You cannot demote or deactivate the last active Super Admin in the system.',
                    ]);
                }
            }
        }

        // Safeguard: Last active administrator lockout prevention
        if ($user->isAdmin() && ! $user->isSuperAdmin() && $user->status === 'active') {
            $isDemoting = ! in_array($validated['role'], ['admin', 'super_admin'], true);
            $isDeactivating = $validated['status'] !== 'active';

            if ($isDemoting || $isDeactivating) {
                $activeAdminCount = User::whereIn('role', ['admin', 'super_admin'])->where('status', 'active')->count();
                if ($activeAdminCount <= 1) {
                    return back()->withInput()->withErrors([
                        'role' => 'Operation denied: You cannot demote or deactivate the last active administrator in the system.',
                    ]);
                }
            }
        }

        // Prevent self-deactivation by the authenticated administrator
        if ($user->id === auth()->id() && $validated['status'] !== 'active') {
            return back()->withInput()->withErrors([
                'status' => 'You cannot deactivate your own active administrator account.',
            ]);
        }

        $oldStatus = $user->status;

        DB::transaction(function () use ($validated, $user, $oldEmail, $newEmail, $emailChanged) {
            $userData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'],
            ];

            if (! empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
                Log::info('Audit log: System Admin [ID: '.auth()->id()."] reset/updated password for User [ID: {$user->id}].");
            }

            $user->update($userData);

            // Record email changes in the existing audit log
            if ($emailChanged) {
                Log::info('Audit log: System Admin [ID: '.auth()->id().', '.auth()->user()->email."] changed email address for User [ID: {$user->id}, Name: {$user->name}] from {$oldEmail} to {$newEmail}.");

                // In-App Security Notification for target user
                SystemNotification::create([
                    'user_id' => $user->id,
                    'type' => 'security_email_changed',
                    'title' => 'Email Address Updated by Administrator',
                    'message' => "Your account email address was changed from {$oldEmail} to {$newEmail} by the System Admin.",
                    'icon' => 'shield-alert',
                    'is_read' => false,
                ]);

                // Email notifications to both old and new addresses
                try {
                    Notification::route('mail', $oldEmail)->notify(new EmailChangedNotification($oldEmail, $newEmail));
                    $user->notify(new EmailChangedNotification($oldEmail, $newEmail));
                } catch (\Throwable $e) {
                    Log::warning('Email security notification failed: '.$e->getMessage());
                }
            }

            // Handle employee linking / unlinking and email synchronization
            if (! empty($validated['employee_id'])) {
                // If previous employee was linked to this user, clear link
                Employee::where('user_id', $user->id)
                    ->where('id', '!=', $validated['employee_id'])
                    ->update(['user_id' => null]);

                $employee = Employee::find($validated['employee_id']);
                if ($employee) {
                    $employee->update([
                        'user_id' => $user->id,
                        'email' => $user->email,
                    ]);
                }
            } elseif ($user->employee) {
                $user->employee->update(['email' => $user->email]);
            }

            // Synchronize with staff record if user has one
            if ($user->staff) {
                $user->staff->update(['email' => $user->email]);
            }

            // If account is deactivated or suspended, immediately terminate active sessions
            if (in_array($validated['status'], ['inactive', 'suspended'], true)) {
                try {
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                } catch (\Throwable $e) {
                    // Session table may not use database driver
                }
            }
        });

        // Notify user if status changed
        if ($oldStatus !== $validated['status']) {
            try {
                $user->notify(new AccountStatusChangedNotification($validated['status']));
            } catch (\Throwable $e) {
                // Continue if mail driver is in test/log mode
            }
        }

        return redirect()->route('admin.users.index')
            ->with('success', "User account for {$user->name} updated successfully.");
    }

    /**
     * Toggle a user's active/inactive status.
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->isSuperAdmin() && ! auth()->user()?->isSuperAdmin()) {
            abort(403, 'Unauthorized. Only Super Admins can modify Super Admin accounts.');
        }

        $request->validate([
            'status' => ['required', 'in:active,inactive,suspended'],
        ]);

        $newStatus = $request->input('status');

        // Prevent self-deactivation
        if ($user->id === auth()->id() && $newStatus !== 'active') {
            return back()->withErrors([
                'error' => 'You cannot deactivate your own active administrator account.',
            ]);
        }

        // Prevent deactivating the last active Super Admin
        if ($user->isSuperAdmin() && $user->status === 'active' && $newStatus !== 'active') {
            $activeSuperAdminCount = User::where('role', 'super_admin')
                ->orWhere(fn ($q) => $q->where('role', 'admin')->where('is_super_admin', true))
                ->where('status', 'active')
                ->count();
            if ($activeSuperAdminCount <= 1) {
                return back()->withErrors([
                    'error' => 'Operation denied: System requires at least one active Super Admin.',
                ]);
            }
        }

        // Prevent deactivating the last active administrator
        if ($user->isAdmin() && ! $user->isSuperAdmin() && $user->status === 'active' && $newStatus !== 'active') {
            $activeAdminCount = User::whereIn('role', ['admin', 'super_admin'])->where('status', 'active')->count();
            if ($activeAdminCount <= 1) {
                return back()->withErrors([
                    'error' => 'Operation denied: System requires at least one active administrator.',
                ]);
            }
        }

        $user->update(['status' => $newStatus]);

        if (in_array($newStatus, ['inactive', 'suspended'], true)) {
            try {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            } catch (\Throwable $e) {
                // database sessions fallback
            }
        }

        try {
            $user->notify(new AccountStatusChangedNotification($newStatus));
        } catch (\Throwable $e) {
            // graceful fallback
        }

        $statusLabel = ucfirst($newStatus);

        return back()->with('success', "User {$user->name}'s account status has been changed to {$statusLabel}.");
    }

    /**
     * Trigger a secure password reset link for the user.
     */
    public function sendPasswordReset(User $user): RedirectResponse
    {
        if ($user->isSuperAdmin() && ! auth()->user()?->isSuperAdmin()) {
            abort(403, 'Unauthorized. Only Super Admins can send password reset links to Super Admins.');
        }

        if ($user->status !== 'active') {
            return back()->withErrors([
                'error' => 'Cannot send password recovery link to an inactive or suspended account.',
            ]);
        }

        $status = Password::broker()->sendResetLink(['email' => $user->email]);

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', "A password reset link has been dispatched to {$user->email}.");
        }

        return back()->withErrors([
            'error' => 'Unable to send password reset email at this time. Please verify mail configuration.',
        ]);
    }
}
