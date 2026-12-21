<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Jobs\RecalculateFinancePortalJob;
use App\Models\Finance\EmployeeSalary;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\PeriodRecalculationHistory;
use App\Models\Finance\TaxConfiguration;
use App\Services\Finance\FinanceSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceSettingController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $settings = FinanceSetting::all()->pluck('value', 'key');
        $recalculationHistory = PeriodRecalculationHistory::orderByDesc('recalculated_at')->take(25)->get();

        return view('admin.finance.settings.index', compact('settings', 'recalculationHistory'));
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'currency' => ['required', 'string', 'max:10'],
            'currency_symbol' => ['required', 'string', 'max:10'],
            'fy_start_month' => ['required', 'integer', 'between:1,12'],
            'employee_epf_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'employer_epf_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'employee_etf_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'employer_etf_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'office_reduction_penalty_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'default_ot_hourly_rate' => ['required', 'numeric', 'min:0'],
            'default_weekend_daily_rate' => ['required', 'numeric', 'min:0'],
            'default_wfh_daily_allowance' => ['required', 'numeric', 'min:0'],
            'default_overnight_hourly_rate' => ['required', 'numeric', 'min:0'],
            'default_holiday_daily_rate' => ['nullable', 'numeric', 'min:0'],
            'corporate_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'auto_lock_days' => ['required', 'integer', 'min:1', 'max:90'],
            'update_employee_profiles' => ['nullable', 'boolean'],
        ]);

        $validated['employer_epf_rate'] = $validated['employer_epf_rate'] ?? 12.00;
        $validated['employee_etf_rate'] = $validated['employee_etf_rate'] ?? 0.00;
        $validated['employer_etf_rate'] = $validated['employer_etf_rate'] ?? 3.00;

        $oldValues = FinanceSetting::all()->pluck('value', 'key')->toArray();

        $validated['default_holiday_daily_rate'] = $validated['default_holiday_daily_rate']
            ?? ($oldValues['default_holiday_daily_rate'] ?? 5000.00);

        // Calculate genuine diffs between old and submitted values
        $diffOld = [];
        $diffNew = [];

        foreach ($validated as $key => $value) {
            if ($key === 'update_employee_profiles') {
                continue;
            }

            $oldVal = $oldValues[$key] ?? null;
            $hasDiff = false;

            if (is_numeric($oldVal) && is_numeric($value)) {
                $hasDiff = abs((float) $oldVal - (float) $value) > 0.0001;
            } else {
                $hasDiff = (string) $oldVal !== (string) $value;
            }

            if ($hasDiff) {
                $diffOld[$key] = $oldVal;
                $diffNew[$key] = $value;
            }

            $group = match ($key) {
                'employee_epf_rate', 'employer_epf_rate', 'employee_etf_rate', 'employer_etf_rate',
                'office_reduction_penalty_percent', 'default_ot_hourly_rate',
                'default_weekend_daily_rate', 'default_wfh_daily_allowance', 'default_overnight_hourly_rate',
                'default_holiday_daily_rate' => 'payroll',
                'corporate_tax_rate' => 'tax',
                default => 'general',
            };

            FinanceSetting::set($key, $value, $group);
        }

        // Keep TaxConfiguration in sync with single source of truth
        TaxConfiguration::query()->update([
            'standard_rate_percent' => $validated['corporate_tax_rate'],
        ]);

        // Update employee profiles that use default rates if requested
        if ($request->boolean('update_employee_profiles', false)) {
            $oldOt = (float) ($oldValues['default_ot_hourly_rate'] ?? 650.0);
            $oldWknd = (float) ($oldValues['default_weekend_daily_rate'] ?? 5000.0);
            $oldWfh = (float) ($oldValues['default_wfh_daily_allowance'] ?? 2000.0);
            $oldNight = (float) ($oldValues['default_overnight_hourly_rate'] ?? 750.0);

            EmployeeSalary::whereNull('ot_hourly_rate')
                ->orWhere('ot_hourly_rate', $oldOt)
                ->update(['ot_hourly_rate' => $validated['default_ot_hourly_rate']]);

            EmployeeSalary::whereNull('weekend_daily_rate')
                ->orWhere('weekend_daily_rate', $oldWknd)
                ->update(['weekend_daily_rate' => $validated['default_weekend_daily_rate']]);

            EmployeeSalary::whereNull('wfh_daily_allowance')
                ->orWhere('wfh_daily_allowance', $oldWfh)
                ->update(['wfh_daily_allowance' => $validated['default_wfh_daily_allowance']]);

            EmployeeSalary::whereNull('overnight_hourly_rate')
                ->orWhere('overnight_hourly_rate', $oldNight)
                ->update(['overnight_hourly_rate' => $validated['default_overnight_hourly_rate']]);
        }

        app(FinanceSettings::class)->flushCache();

        $audit = null;
        if (! empty($diffNew)) {
            $audit = FinanceAuditLog::log(
                actionType: 'finance_settings_updated',
                module: 'settings',
                recordId: null,
                recordType: FinanceSetting::class,
                oldValue: $diffOld,
                newValue: $diffNew,
                reason: 'Finance settings updated by Super Admin - triggered global recalculation'
            );
        }

        // Recalculate all periods (payroll, profit & loss, and corporate tax)
        RecalculateFinancePortalJob::dispatchSync($audit?->id);

        $redirect = redirect()->route('admin.finance.settings.index')
            ->with('success', 'Finance settings updated successfully. All periods across the Finance Portal have been recalculated and synchronized.');

        if (isset($diffNew['currency']) || isset($diffNew['currency_symbol'])) {
            $redirect->with('currency_warning', 'Changing currency only changes the label. Existing amounts are NOT converted.');
        }

        return $redirect;
    }
}
