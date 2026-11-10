<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\FinanceApproval;
use App\Models\FinanceAuditLog;
use App\Models\FinanceTransaction;
use App\Models\LeaveRequest;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\ProfitLossStatement;
use App\Models\SalaryAdjustment;
use App\Models\TaxCalculation;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SuperAdminDashboardController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService
    ) {}

    /**
     * Display the Executive Command Dashboard for Super Admin.
     */
    public function index(Request $request): View
    {
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $selectedDate = $request->input('date', Carbon::today()->toDateString());

        $dateCarbon = Carbon::parse($selectedDate);
        $monthCarbon = Carbon::createFromFormat('Y-m', $selectedMonth);

        // Ensure attendance records exist for today / selected date
        $this->attendanceService->ensureDailyAttendanceRecords($dateCarbon);

        // --- 1. WORKFORCE & LIVE ATTENDANCE PULSE ---
        $totalEmployees = Employee::where('status', 'active')->count();

        $dayShiftEmployees = Employee::whereHas('shift', function ($q) {
            $q->where('type', 'day');
        })->where('status', 'active')->count();

        $nightShiftEmployees = Employee::whereHas('shift', function ($q) {
            $q->where('type', 'night');
        })->where('status', 'active')->count();

        $todayAttendances = Attendance::with(['employee.shift', 'shift'])
            ->whereHas('employee', function ($q) {
                $q->where('status', 'active');
            })
            ->where('attendance_date', $selectedDate)
            ->get();

        $presentToday = $todayAttendances->where('status', 'present')->count();
        $lateToday = $todayAttendances->where('status', 'late')->count();
        $absentToday = $todayAttendances->where('status', 'absent')->count();
        $halfDayToday = $todayAttendances->where('status', 'half_day')->count();
        $leaveToday = $todayAttendances->where('status', 'leave')->count();

        $currentlyWorking = Attendance::whereHas('employee', function ($q) {
            $q->where('status', 'active');
        })
            ->where('attendance_date', $selectedDate)
            ->whereNotNull('check_in')
            ->whereNull('check_out')
            ->count();

        $expectedToday = $dateCarbon->isWeekend() ? 0 : $dayShiftEmployees;
        $attendanceRate = $expectedToday > 0 ? min(100, round((($presentToday + $lateToday) / $expectedToday) * 100, 1)) : 100.0;

        // --- 2. EXECUTIVE FINANCIAL INTELLIGENCE (SUPER ADMIN ONLY) ---
        $currentPeriod = PayrollPeriod::where('year_month', $selectedMonth)->first();
        $payrollRecords = $currentPeriod
            ? PayrollRecord::where('payroll_period_id', $currentPeriod->id)->get()
            : collect();

        $totalBasic = (float) $payrollRecords->sum('basic_salary');
        $totalGross = (float) $payrollRecords->sum('gross_salary');
        $totalOt = (float) $payrollRecords->sum('ot_payment_final');
        $totalNight = (float) $payrollRecords->sum('night_payment_final');
        $totalRemote = (float) $payrollRecords->sum('remote_payment_final');
        $totalDeductions = (float) $payrollRecords->sum('total_deductions');
        $totalNet = (float) $payrollRecords->sum('net_salary');

        // Fallback to salary structures if payroll period not generated yet
        if ($totalBasic <= 0) {
            $totalBasic = (float) Employee::where('status', 'active')
                ->with('salaryStructure')
                ->get()
                ->sum(fn ($e) => (float) ($e->salaryStructure?->basic_salary ?? 0));
        }

        // P&L Metrics for selected month
        $pnl = ProfitLossStatement::where('reporting_month', $selectedMonth)->first();
        $latestApprovedPnl = ProfitLossStatement::where('status', 'approved')->latest('reporting_month')->first();

        $txStart = $monthCarbon->copy()->startOfMonth()->toDateString();
        $txEnd = $monthCarbon->copy()->endOfMonth()->toDateString();

        $txIncome = (float) FinanceTransaction::where('type', 'income')
            ->whereBetween('transaction_date', [$txStart, $txEnd])
            ->sum('amount');

        $txExpenses = (float) FinanceTransaction::where('type', 'expense')
            ->whereBetween('transaction_date', [$txStart, $txEnd])
            ->sum('amount');

        $activePnl = $pnl ?? $latestApprovedPnl;
        $companyRevenue = $activePnl ? (float) $activePnl->total_revenue : $txIncome;
        $costOfSales = $activePnl ? (float) $activePnl->total_cost_of_sales : 0.0;
        $operatingExpenses = $activePnl ? (float) $activePnl->total_operating_expenses : ($txExpenses + $totalGross);
        $totalExpenses = $costOfSales + $operatingExpenses;
        $netProfit = $activePnl ? (float) $activePnl->net_profit_after_tax : ($companyRevenue - $totalExpenses);
        $netMargin = $companyRevenue > 0 ? round(($netProfit / $companyRevenue) * 100, 1) : 0.0;

        // Corporate Tax for period
        $taxPayable = (float) TaxCalculation::where('period', $selectedMonth)->sum('final_tax_payable');
        if ($taxPayable <= 0 && $activePnl) {
            $taxPayable = (float) $activePnl->income_tax_expense;
        }

        // --- 3. SYSTEM GOVERNANCE & PENDING APPROVALS ---
        $pendingFinanceApprovals = FinanceApproval::where('status', 'pending')->count();
        $pendingLeaves = LeaveRequest::where('status', 'pending')->count();
        $pendingExtraWork = ExtraWork::where('status', 'pending')->count();
        $pendingAdjustments = SalaryAdjustment::where('year_month', $selectedMonth)->where('status', 'pending')->count();
        $totalPendingCount = $pendingFinanceApprovals + $pendingLeaves + $pendingExtraWork + $pendingAdjustments;

        $userCounts = [
            'super_admin' => User::where('role', 'super_admin')->count(),
            'admin' => User::where('role', 'admin')->count(),
            'staff' => User::where('role', 'staff')->count(),
            'employee' => User::where('role', 'employee')->count(),
            'total' => User::count(),
        ];

        // Recent Audit Trail & Approvals
        $recentAuditLogs = FinanceAuditLog::with('user')
            ->latest()
            ->take(6)
            ->get();

        $recentApprovals = FinanceApproval::with('actor')
            ->latest()
            ->take(5)
            ->get();

        // 12-month selector history
        $availableMonths = [];
        for ($i = 0; $i < 12; $i++) {
            $m = Carbon::now()->subMonths($i)->format('Y-m');
            $availableMonths[$m] = Carbon::createFromFormat('Y-m', $m)->format('F Y');
        }

        return view('super_admin.dashboard', compact(
            'selectedMonth',
            'selectedDate',
            'totalEmployees',
            'dayShiftEmployees',
            'nightShiftEmployees',
            'presentToday',
            'lateToday',
            'absentToday',
            'halfDayToday',
            'leaveToday',
            'currentlyWorking',
            'attendanceRate',
            'totalBasic',
            'totalGross',
            'totalOt',
            'totalNight',
            'totalRemote',
            'totalDeductions',
            'totalNet',
            'pnl',
            'activePnl',
            'companyRevenue',
            'totalExpenses',
            'costOfSales',
            'operatingExpenses',
            'netProfit',
            'netMargin',
            'taxPayable',
            'pendingFinanceApprovals',
            'pendingLeaves',
            'pendingExtraWork',
            'pendingAdjustments',
            'totalPendingCount',
            'userCounts',
            'recentAuditLogs',
            'recentApprovals',
            'availableMonths'
        ));
    }
}
