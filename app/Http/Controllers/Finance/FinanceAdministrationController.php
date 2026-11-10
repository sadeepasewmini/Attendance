<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceAuditLog;
use App\Models\PayrollPeriod;
use App\Models\ProfitLossStatement;
use App\Models\SalaryRevision;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceAdministrationController extends Controller
{
    /**
     * Manage Finance Users and Permissions.
     */
    public function users(): View
    {
        $users = User::with('employee')
            ->whereIn('role', ['admin', 'staff', 'employee'])
            ->orderBy('name')
            ->paginate(20);

        return view('finance.admin.users', [
            'users' => $users,
        ]);
    }

    /**
     * Update user finance role (Admin only).
     */
    public function updateRole(Request $request, int $userId): RedirectResponse
    {
        if (! auth()->user()->isAdmin()) {
            return back()->with('error', 'Only Administrators have permission to assign finance roles.');
        }

        $validated = $request->validate([
            'finance_role' => ['nullable', 'in:accountant,finance_manager'],
        ]);

        $user = User::findOrFail($userId);
        $oldRole = $user->finance_role;
        $user->update(['finance_role' => $validated['finance_role']]);

        FinanceAuditLog::record(
            action: 'finance_role_assigned',
            entityName: "User {$user->name} ({$user->email})",
            model: $user,
            oldValues: ['finance_role' => $oldRole],
            newValues: ['finance_role' => $validated['finance_role']]
        );

        return back()->with('success', "Finance role for {$user->name} updated to ".($validated['finance_role'] ? ucwords(str_replace('_', ' ', $validated['finance_role'])) : 'None').'.');
    }

    /**
     * Central Approval Workflow Inbox.
     */
    public function approvals(): View
    {
        $pendingPayrolls = PayrollPeriod::where('status', 'under_review')->with(['submitter', 'calculator'])->get();
        $pendingRevisions = SalaryRevision::where('status', 'pending')->with(['employee', 'requester'])->get();
        $pendingPnls = ProfitLossStatement::where('status', 'submitted')->with('preparer')->get();

        return view('finance.admin.approvals', [
            'pendingPayrolls' => $pendingPayrolls,
            'pendingRevisions' => $pendingRevisions,
            'pendingPnls' => $pendingPnls,
        ]);
    }

    /**
     * Searchable Finance Audit Logs.
     */
    public function auditLogs(Request $request): View
    {
        $search = $request->input('search');
        $action = $request->input('action');

        $logs = FinanceAuditLog::with('user')
            ->when($action, fn ($q) => $q->where('action', $action))
            ->when($search, function ($q, $search) {
                $q->where('entity_name', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $actions = FinanceAuditLog::select('action')->distinct()->pluck('action');

        return view('finance.admin.audit_logs', [
            'logs' => $logs,
            'actions' => $actions,
            'search' => $search,
            'selectedAction' => $action,
        ]);
    }

    /**
     * Finance Settings.
     */
    public function settings(): View
    {
        $settings = [
            'company_name' => Setting::get('company_name', 'INSCRIPT (PRIVATE) LIMITED'),
            'currency_symbol' => Setting::get('finance_currency', 'LKR'),
            'standard_hours_divisor' => Setting::get('finance_hours_divisor', '200'),
            'ot_multiplier' => Setting::get('finance_ot_multiplier', '1.5'),
            'night_rate' => Setting::get('finance_night_rate', '1500'),
            'shortage_reduction_percent' => Setting::get('finance_shortage_reduction', '50'),
        ];

        return view('finance.admin.settings', [
            'settings' => $settings,
        ]);
    }

    /**
     * Update Finance Settings.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        if (! auth()->user()->isAdmin()) {
            return back()->with('error', 'Only Administrators have permission to modify finance settings.');
        }

        $validated = $request->validate([
            'currency_symbol' => ['required', 'string', 'max:10'],
            'standard_hours_divisor' => ['required', 'numeric', 'min:50', 'max:300'],
            'ot_multiplier' => ['required', 'numeric', 'min:1.0', 'max:3.0'],
            'night_rate' => ['required', 'numeric', 'min:0'],
            'shortage_reduction_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        Setting::updateOrCreate(['key' => 'finance_currency'], ['value' => $validated['currency_symbol'], 'group' => 'finance']);
        Setting::updateOrCreate(['key' => 'finance_hours_divisor'], ['value' => $validated['standard_hours_divisor'], 'group' => 'finance']);
        Setting::updateOrCreate(['key' => 'finance_ot_multiplier'], ['value' => $validated['ot_multiplier'], 'group' => 'finance']);
        Setting::updateOrCreate(['key' => 'finance_night_rate'], ['value' => $validated['night_rate'], 'group' => 'finance']);
        Setting::updateOrCreate(['key' => 'finance_shortage_reduction'], ['value' => $validated['shortage_reduction_percent'], 'group' => 'finance']);

        FinanceAuditLog::record(action: 'finance_settings_updated', entityName: 'Finance Settings', newValues: $validated);

        return back()->with('success', 'Finance configuration settings updated.');
    }
}
