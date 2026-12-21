<?php

use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EmployeeController as AdminEmployeeController;
use App\Http\Controllers\Admin\ExtraWorkController as AdminExtraWorkController;
use App\Http\Controllers\Admin\Finance\EmployeeEpfController;
use App\Http\Controllers\Admin\Finance\EmployeeSalaryController;
use App\Http\Controllers\Admin\Finance\ExpenseController;
use App\Http\Controllers\Admin\Finance\FinanceAuditLogController;
use App\Http\Controllers\Admin\Finance\FinanceCategoryController;
use App\Http\Controllers\Admin\Finance\FinanceDashboardController;
use App\Http\Controllers\Admin\Finance\FinanceReportController;
use App\Http\Controllers\Admin\Finance\FinanceSettingController;
use App\Http\Controllers\Admin\Finance\IncomeController;
use App\Http\Controllers\Admin\Finance\PayrollController;
use App\Http\Controllers\Admin\Finance\ProfitLossController;
use App\Http\Controllers\Admin\Finance\SalaryAdjustmentController;
use App\Http\Controllers\Admin\Finance\TaxManagementController;
use App\Http\Controllers\Admin\HolidayController as AdminHolidayController;
use App\Http\Controllers\Admin\InvitationController as AdminInvitationController;
use App\Http\Controllers\Admin\LateArrivalRequestController as AdminLateArrivalRequestController;
use App\Http\Controllers\Admin\LeaveController as AdminLeaveController;
use App\Http\Controllers\Admin\OvertimeController as AdminOvertimeController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\ShiftController as AdminShiftController;
use App\Http\Controllers\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\InvitationAcceptanceController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Employee\AttendanceController as EmployeeAttendanceController;
use App\Http\Controllers\Employee\DashboardController as EmployeeDashboardController;
use App\Http\Controllers\Employee\ExtraWorkController as EmployeeExtraWorkController;
use App\Http\Controllers\Employee\LateArrivalRequestController as EmployeeLateArrivalRequestController;
use App\Http\Controllers\Employee\LeaveController as EmployeeLeaveController;
use App\Http\Controllers\Employee\OvertimeController as EmployeeOvertimeController;
use App\Http\Controllers\Employee\ProfileController as EmployeeProfileController;
use App\Http\Controllers\Employee\ShiftController as EmployeeShiftController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff\AttendanceController as StaffAttendanceController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\EmployeeController as StaffEmployeeController;
use App\Http\Controllers\Staff\ExtraWorkController as StaffExtraWorkController;
use App\Http\Controllers\Staff\LeaveController as StaffLeaveController;
use App\Http\Controllers\Staff\OvertimeController as StaffOvertimeController;
use App\Http\Controllers\Staff\ReportController as StaffReportController;
use App\Http\Controllers\SuperAdmin\SuperAdminSummaryController;
use App\Http\Controllers\TaskTracker\MyTasksController;
use App\Http\Controllers\TaskTracker\ProjectController;
use App\Http\Controllers\TaskTracker\TaskController;
use App\Http\Controllers\TaskTracker\TaskDashboardController;
use App\Http\Controllers\TaskTracker\TaskReportController;
use App\Http\Controllers\TaskTracker\TeamWorkloadController;
use App\Http\Controllers\ThemePreferenceController;
use App\Http\Controllers\WorkFromHomeController;
use App\Mail\LeaveRequestSubmittedMail;
use App\Mail\PasswordResetOtpMail;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

// CRITICAL REQUIREMENT: Public Sign Up is completely disabled
Route::match(['get', 'post'], '/register', function () {
    abort(404);
});
Route::match(['get', 'post'], '/signup', function () {
    abort(404);
});

// Guest Routes
Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// CSP Violation Reporting endpoint (throttled, size-limited, no auth)
Route::post('/csp-report', function (Request $request) {
    $content = (string) $request->getContent();
    if (strlen($content) > 4096) {
        return response()->noContent(413);
    }
    Log::info('CSP violation report', [
        'ip' => $request->ip(),
        'report' => json_decode($content, true) ?? $content,
    ]);

    return response()->noContent();
})->middleware('throttle:30,1')->withoutMiddleware([VerifyCsrfToken::class])->name('csp.report');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Password Reset & Email OTP Routes
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendOtp'])->name('password.email')->middleware('throttle:6,1');
    Route::get('/verify-otp', [PasswordResetController::class, 'showVerifyOtp'])->name('password.otp.show');
    Route::post('/verify-otp', [PasswordResetController::class, 'verifyOtp'])->name('password.otp.verify')->middleware('throttle:10,1');
    Route::post('/resend-otp', [PasswordResetController::class, 'resendOtp'])->name('password.otp.resend')->middleware('throttle:6,1');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update')->middleware('throttle:10,1');
    Route::get('/reset-password-success', [PasswordResetController::class, 'showResetSuccess'])->name('password.success');

    // Secure Single-Use Invitation Acceptance
    Route::get('/invitations/{token}', [InvitationAcceptanceController::class, 'show'])->name('invitations.show');
    Route::post('/invitations/{token}', [InvitationAcceptanceController::class, 'accept'])->name('invitations.accept')->middleware('throttle:6,1');
});

// Authenticated Shared Routes (Universal)
Route::middleware('auth')->group(function () {
    Route::post('/theme-preference', [ThemePreferenceController::class, 'update'])->name('theme.update')->middleware('throttle:60,1');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/summary', [NotificationController::class, 'summary'])->name('notifications.summary');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');

    // Universal Profile & Account Settings (Admin, Staff, Project Leader, Employee)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/remove-photo', [ProfileController::class, 'removePhoto'])->name('profile.removePhoto');
    Route::put('/profile/email', [ProfileController::class, 'updateEmail'])->name('profile.email.update')->middleware('throttle:6,1');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update')->middleware('throttle:6,1');

    // Work From Home (WFH) / Remote Work (Role-aware: Employee, Staff, Admin, Super Admin)
    Route::get('/work-from-home', [WorkFromHomeController::class, 'index'])->name('work-from-home.index');
    Route::post('/work-from-home', [WorkFromHomeController::class, 'store'])->name('work-from-home.store')->middleware('super_admin.readonly');
    Route::patch('/work-from-home/{extraWork}/status', [WorkFromHomeController::class, 'updateStatus'])->name('work-from-home.updateStatus')->middleware(['role:admin', 'super_admin.readonly']);
    Route::delete('/work-from-home/{extraWork}', [WorkFromHomeController::class, 'destroy'])->name('work-from-home.destroy')->middleware('super_admin.readonly');
    Route::get('/work-from-home/{extraWork}/attachment', [WorkFromHomeController::class, 'attachment'])->name('work-from-home.attachment');
});

// ADMIN ROUTES (Full CRUD)
Route::middleware(['auth', 'role:admin', 'super_admin.readonly'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Employees Management
    Route::post('employees/{employee}/remove-photo', [AdminEmployeeController::class, 'removePhoto'])->name('employees.removePhoto');
    Route::resource('employees', AdminEmployeeController::class);

    // Staff Management
    Route::post('staff/{staff}/remove-avatar', [AdminStaffController::class, 'removeAvatar'])->name('staff.removeAvatar');
    Route::resource('staff', AdminStaffController::class);

    // Shifts Management
    Route::post('shifts/assign', [AdminShiftController::class, 'assign'])->name('shifts.assign');
    Route::resource('shifts', AdminShiftController::class);

    // Attendance Management
    Route::post('attendance/quick-clock', [AdminAttendanceController::class, 'quickClock'])->name('attendance.quickClock');
    Route::post('attendance/{attendance}/toggle-day-shift', [AdminAttendanceController::class, 'toggleDayShift'])->name('attendance.toggleDayShift');
    Route::post('attendance/{attendance}/toggle-night-shift', [AdminAttendanceController::class, 'toggleNightShift'])->name('attendance.toggleNightShift');
    Route::match(['post', 'patch'], 'attendance/{attendance}/late-reason', [AdminAttendanceController::class, 'updateLateReason'])->name('attendance.updateLateReason');
    Route::resource('attendance', AdminAttendanceController::class);

    // Holiday Management
    Route::get('holidays/events', [AdminHolidayController::class, 'calendarEvents'])->name('holidays.events');
    Route::post('holidays/sync', [AdminHolidayController::class, 'sync'])->name('holidays.sync');
    Route::resource('holidays', AdminHolidayController::class);

    // Leave Management
    Route::patch('leave/{leave}/status', [AdminLeaveController::class, 'updateStatus'])->name('leave.updateStatus');
    Route::resource('leave', AdminLeaveController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);

    // Overtime Management
    Route::patch('overtime/{overtime}/status', [AdminOvertimeController::class, 'updateStatus'])->name('overtime.updateStatus');
    Route::resource('overtime', AdminOvertimeController::class)->only(['index', 'store', 'destroy']);

    // Remote / Extra Work Management
    Route::patch('extra-work/{extraWork}/status', [AdminExtraWorkController::class, 'updateStatus'])->name('extra-work.updateStatus');
    Route::resource('extra-work', AdminExtraWorkController::class)->only(['index', 'store', 'destroy']);

    // Advance Late Arrival Requests
    Route::get('late-arrival-requests', [AdminLateArrivalRequestController::class, 'index'])->name('late-arrival-requests.index');
    Route::patch('late-arrival-requests/{lateArrivalRequest}/status', [AdminLateArrivalRequestController::class, 'updateStatus'])->name('late-arrival-requests.updateStatus');
    Route::get('late-arrival-requests/{lateArrivalRequest}/attachment', [AdminLateArrivalRequestController::class, 'attachment'])->name('late-arrival-requests.attachment');

    // Reports & Exports
    Route::get('reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('reports/monthly', [AdminReportController::class, 'monthly'])->name('reports.monthly');
    Route::get('reports/monthly/export', [AdminReportController::class, 'exportMonthly'])->name('reports.monthly.export');
    Route::get('reports/monthly/pdf', [AdminReportController::class, 'exportMonthlyPdf'])->name('reports.monthly.pdf');
    Route::get('reports/analytics', [AdminReportController::class, 'employeeAnalytics'])->name('reports.analytics');
    Route::get('reports/export', [AdminReportController::class, 'export'])->name('reports.export');

    // User Accounts & Access Control Management
    Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('users/create', [AdminUserController::class, 'create'])->name('users.create');
    Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
    Route::get('users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::patch('users/{user}/status', [AdminUserController::class, 'toggleStatus'])->name('users.toggleStatus');
    Route::post('users/{user}/send-reset', [AdminUserController::class, 'sendPasswordReset'])->name('users.sendReset');

    // User Invitations
    Route::post('invitations', [AdminInvitationController::class, 'store'])->name('invitations.store')->middleware('throttle:15,1');
    Route::post('invitations/{invitation}/resend', [AdminInvitationController::class, 'resend'])->name('invitations.resend')->middleware('throttle:10,1');
    Route::delete('invitations/{invitation}', [AdminInvitationController::class, 'revoke'])->name('invitations.revoke');

    // Settings
    Route::get('settings', [AdminSettingController::class, 'index'])->name('settings.index');
    Route::post('settings', [AdminSettingController::class, 'update'])->name('settings.update');
    Route::get('settings/email-recipients', [AdminSettingController::class, 'emailRecipients'])->name('settings.email-recipients');
    Route::post('settings/email-recipients', [AdminSettingController::class, 'updateEmailRecipients'])->name('settings.email-recipients.update');
    Route::get('settings/monthly-report-email', [AdminSettingController::class, 'monthlyReportEmail'])->name('settings.monthly-report-email');
    Route::post('settings/monthly-report-email', [AdminSettingController::class, 'updateMonthlyReportEmail'])->name('settings.monthly-report-email.update');
    Route::post('settings/monthly-report-email/send-now', [AdminSettingController::class, 'sendMonthlyReportNow'])->name('settings.monthly-report-email.send-now');

    // EXCLUSIVE FINANCE PORTAL (Super Admin Only)
    Route::middleware(['super_admin'])->prefix('finance')->name('finance.')->group(function () {
        Route::get('/', function () {
            return redirect()->route('admin.finance.dashboard');
        });
        Route::get('/dashboard', [FinanceDashboardController::class, 'index'])->name('dashboard');

        // 2. Employee Salaries
        Route::get('/salaries', [EmployeeSalaryController::class, 'index'])->name('salaries.index');
        Route::get('/salaries/export', [EmployeeSalaryController::class, 'export'])->name('salaries.export');
        Route::get('/salaries/{employee}/edit', [EmployeeSalaryController::class, 'edit'])->name('salaries.edit');
        Route::put('/salaries/{employee}', [EmployeeSalaryController::class, 'update'])->name('salaries.update');
        Route::post('/salaries/{employee}/modify', [EmployeeSalaryController::class, 'modify'])->name('salaries.modify');

        // 3. Salary Adjustments
        Route::get('/adjustments', [SalaryAdjustmentController::class, 'index'])->name('adjustments.index');
        Route::post('/adjustments', [SalaryAdjustmentController::class, 'store'])->name('adjustments.store');
        Route::delete('/adjustments/{adjustment}', [SalaryAdjustmentController::class, 'destroy'])->name('adjustments.destroy');

        // 4. Monthly Payroll
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::post('/payroll/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
        Route::get('/payroll/{payroll}', [PayrollController::class, 'show'])->name('payroll.show');
        Route::get('/payroll/{payroll}/payslip/{item}', [PayrollController::class, 'payslip'])->name('payroll.payslip');
        Route::post('/payroll/{payroll}/approve', [PayrollController::class, 'approve'])->name('payroll.approve');
        Route::post('/payroll/{payroll}/mark-paid', [PayrollController::class, 'markPaid'])->name('payroll.markPaid');
        Route::get('/payroll/{payroll}/export', [PayrollController::class, 'export'])->name('payroll.export');

        // 5. EPF Management (Employee EPF Only - 8%)
        Route::get('/epf', [EmployeeEpfController::class, 'index'])->name('epf.index');
        Route::post('/epf/remittance', [EmployeeEpfController::class, 'storeRemittance'])->name('epf.storeRemittance');
        Route::get('/epf/export', [EmployeeEpfController::class, 'exportSchedule'])->name('epf.export');

        // 6. Profit & Loss Statement (P&L)
        Route::get('/pnl', [ProfitLossController::class, 'index'])->name('pnl.index');
        Route::post('/pnl/{statement}/lines', [ProfitLossController::class, 'storeLine'])->name('pnl.storeLine');
        Route::put('/pnl/{statement}/lines/{line}', [ProfitLossController::class, 'updateLine'])->name('pnl.updateLine');
        Route::delete('/pnl/{statement}/lines/{line}', [ProfitLossController::class, 'destroyLine'])->name('pnl.destroyLine');
        Route::post('/pnl/{statement}/lock', [ProfitLossController::class, 'lock'])->name('pnl.lock');
        Route::post('/pnl/{statement}/reopen', [ProfitLossController::class, 'reopen'])->name('pnl.reopen');
        Route::get('/pnl/{statement}/export', [ProfitLossController::class, 'export'])->name('pnl.export');
        Route::get('/pnl/{statement}/pdf', [ProfitLossController::class, 'exportPdf'])->name('pnl.pdf');

        // 7. Income Management
        Route::get('/income', [IncomeController::class, 'index'])->name('income.index');
        Route::post('/income', [IncomeController::class, 'store'])->name('income.store');
        Route::put('/income/{transaction}', [IncomeController::class, 'update'])->name('income.update');
        Route::delete('/income/{transaction}', [IncomeController::class, 'destroy'])->name('income.destroy');

        // 8. Expense Management
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::put('/expenses/{transaction}', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{transaction}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

        // 9. Finance Categories (Super Admin Exclusive)
        Route::get('/categories', [FinanceCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [FinanceCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [FinanceCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [FinanceCategoryController::class, 'destroy'])->name('categories.destroy');

        // 10. Tax Management
        Route::get('/tax', [TaxManagementController::class, 'index'])->name('tax.index');
        Route::post('/tax/config', [TaxManagementController::class, 'updateConfig'])->name('tax.updateConfig');
        Route::post('/tax/{assessment}/annual-adjustments', [TaxManagementController::class, 'updateAnnualAdjustments'])->name('tax.updateAnnualAdjustments');
        Route::post('/tax/{assessment}/payment', [TaxManagementController::class, 'recordPayment'])->name('tax.recordPayment');
        Route::post('/tax/{assessment}/adjustments', [TaxManagementController::class, 'storeAdjustment'])->name('tax.storeAdjustment');
        Route::delete('/tax/{assessment}/adjustments/{adjustment}', [TaxManagementController::class, 'destroyAdjustment'])->name('tax.destroyAdjustment');
        Route::post('/tax/{assessment}/reconcile-historical', [TaxManagementController::class, 'reconcileHistorical'])->name('tax.reconcileHistorical');
        Route::post('/tax/instalments/sync-act11', [TaxManagementController::class, 'syncAct11Instalments'])->name('tax.instalments.syncAct11');
        Route::post('/tax/instalments/{instalment}', [TaxManagementController::class, 'updateInstalment'])->name('tax.updateInstalment');
        Route::post('/tax/instalments/{instalment}/payment', [TaxManagementController::class, 'recordInstalmentPayment'])->name('tax.recordInstalmentPayment');
        Route::post('/tax/rate-rules', [TaxManagementController::class, 'storeRateRule'])->name('tax.storeRateRule');
        Route::post('/tax/rate-rules/{rule}/approve', [TaxManagementController::class, 'approveRateRule'])->name('tax.approveRateRule');
        Route::post('/tax/reserve/settings', [TaxManagementController::class, 'updateReserveSettings'])->name('tax.updateReserveSettings');
        Route::post('/tax/reserve/entries', [TaxManagementController::class, 'storeReserveEntry'])->name('tax.storeReserveEntry');
        // Tax Review & FY 2025/26 Legal Adjustment Schedules
        Route::post('/tax/review/revenue', [TaxManagementController::class, 'storeRevenueReview'])->name('tax.review.revenue.store');
        Route::put('/tax/review/revenue/{review}', [TaxManagementController::class, 'updateRevenueReview'])->name('tax.review.revenue.update');
        Route::delete('/tax/review/revenue/{review}', [TaxManagementController::class, 'destroyRevenueReview'])->name('tax.review.revenue.destroy');
        Route::post('/tax/review/assets', [TaxManagementController::class, 'storeFixedAsset'])->name('tax.review.assets.store');
        Route::put('/tax/review/assets/{asset}', [TaxManagementController::class, 'updateFixedAsset'])->name('tax.review.assets.update');
        Route::delete('/tax/review/assets/{asset}', [TaxManagementController::class, 'destroyFixedAsset'])->name('tax.review.assets.destroy');
        Route::post('/tax/review/losses', [TaxManagementController::class, 'storeLossCarryforward'])->name('tax.review.losses.store');
        Route::put('/tax/review/losses/{loss}', [TaxManagementController::class, 'updateLossCarryforward'])->name('tax.review.losses.update');
        Route::delete('/tax/review/losses/{loss}', [TaxManagementController::class, 'destroyLossCarryforward'])->name('tax.review.losses.destroy');
        Route::post('/tax/review/exports', [TaxManagementController::class, 'storeExportContract'])->name('tax.review.exports.store');
        Route::put('/tax/review/exports/{contract}', [TaxManagementController::class, 'updateExportContract'])->name('tax.review.exports.update');
        Route::delete('/tax/review/exports/{contract}', [TaxManagementController::class, 'destroyExportContract'])->name('tax.review.exports.destroy');
        Route::post('/tax/review/checklist/{item}', [TaxManagementController::class, 'updateChecklistItem'])->name('tax.review.checklist.update');
        Route::post('/tax/review/{assessment}/apply', [TaxManagementController::class, 'applyReviewToAssessment'])->name('tax.review.apply');
        Route::get('/tax/reconciliation/print', [TaxManagementController::class, 'printReconciliation'])->name('tax.reconciliation.print');
        Route::post('/tax/review/expenses', [TaxManagementController::class, 'storeExpenseReview'])->name('tax.review.expenses.store');
        Route::delete('/tax/review/expenses/{expense}', [TaxManagementController::class, 'destroyExpenseReview'])->name('tax.review.expenses.destroy');
        Route::post('/tax/review/parameters/{parameter}', [TaxManagementController::class, 'updateStatutoryParameter'])->name('tax.review.parameters.update');
        // Phase 2: WHT/AIT & Payroll APIT
        Route::post('/tax/wht', [TaxManagementController::class, 'storeWithholdingEntry'])->name('tax.wht.store');
        Route::post('/tax/wht/{entry}/match-cit', [TaxManagementController::class, 'matchWithholdingToCit'])->name('tax.wht.matchCit');
        Route::post('/tax/wht/{entry}/remit', [TaxManagementController::class, 'markWithholdingRemitted'])->name('tax.wht.remit');
        Route::delete('/tax/wht/{entry}', [TaxManagementController::class, 'destroyWithholdingEntry'])->name('tax.wht.destroy');
        Route::post('/tax/apit/sync', [TaxManagementController::class, 'syncPayrollApit'])->name('tax.apit.sync');
        Route::post('/tax/apit/{apit}/remit', [TaxManagementController::class, 'markApitRemitted'])->name('tax.apit.remit');
        // Phase 3: VAT & SSCL
        Route::post('/tax/indirect/registration', [TaxManagementController::class, 'updateIndirectTaxStatus'])->name('tax.indirect.registration');
        Route::post('/tax/indirect/entries', [TaxManagementController::class, 'storeIndirectTaxEntry'])->name('tax.indirect.entries.store');
        Route::delete('/tax/indirect/entries/{entry}', [TaxManagementController::class, 'destroyIndirectTaxEntry'])->name('tax.indirect.entries.destroy');
        Route::post('/tax/indirect/returns', [TaxManagementController::class, 'generateIndirectTaxReturn'])->name('tax.indirect.returns.generate');
        // Phase 4: Tax Calendar & Reminders
        Route::post('/tax/reminders/send', [TaxManagementController::class, 'sendTaxReminders'])->name('tax.reminders.send');
        // Phase 5: Evidence Uploads, Review/Lock & Excel Export
        Route::post('/tax/assessments/{assessment}/lock', [TaxManagementController::class, 'lockAssessment'])->name('tax.assessment.lock');
        Route::post('/tax/evidence', [TaxManagementController::class, 'uploadEvidence'])->name('tax.evidence.store');
        Route::get('/tax/evidence/{document}/download', [TaxManagementController::class, 'downloadEvidence'])->name('tax.evidence.download');
        Route::delete('/tax/evidence/{document}', [TaxManagementController::class, 'destroyEvidence'])->name('tax.evidence.destroy');
        Route::get('/tax/export/excel', [TaxManagementController::class, 'exportExcel'])->name('tax.export.excel');
        // Advanced Tax Management Phase 2 Foundation Routes
        Route::post('/tax/financial-years', [TaxManagementController::class, 'storeFinancialYear'])->name('tax.financialYears.store');
        Route::post('/tax/financial-years/{financialYear}/status', [TaxManagementController::class, 'updateFinancialYearStatus'])->name('tax.financialYears.status');
        Route::post('/tax/profile', [TaxManagementController::class, 'updateTaxProfile'])->name('tax.profile.update');
        Route::post('/tax/company/switch', [TaxManagementController::class, 'switchCompany'])->name('tax.company.switch');
        Route::post('/tax/sync-pnl', [TaxManagementController::class, 'syncPnl'])->name('tax.syncPnl');

        // 10. Financial Reports
        Route::get('/reports', [FinanceReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export/{type}', [FinanceReportController::class, 'export'])->name('reports.export');

        // 11. Finance Settings
        Route::get('/settings', [FinanceSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [FinanceSettingController::class, 'update'])->name('settings.update');

        // 12. Audit Logs
        Route::get('/audit-logs', [FinanceAuditLogController::class, 'index'])->name('audit-logs.index');
    });
});

// SUPER ADMIN SUMMARY-ONLY ROUTES (Read-Only Attendance & Workforce)
Route::middleware(['auth', 'super_admin'])->prefix('super-admin')->name('super_admin.')->group(function () {
    Route::get('/dashboard', [SuperAdminSummaryController::class, 'dashboard'])->name('dashboard');
    Route::get('/attendance-summary', [SuperAdminSummaryController::class, 'attendanceSummary'])->name('attendance.summary');
    Route::get('/workforce-summary', [SuperAdminSummaryController::class, 'workforceSummary'])->name('workforce.summary');
    Route::get('/leaves-extra-work-summary', [SuperAdminSummaryController::class, 'leavesExtraWorkSummary'])->name('leaves_extra_work.summary');
    Route::patch('/leaves/{leave}/status', [SuperAdminSummaryController::class, 'updateLeaveStatus'])->name('leaves.updateStatus');
    Route::delete('/leaves/{leave}', [SuperAdminSummaryController::class, 'destroyLeave'])->name('leaves.destroy');
    Route::get('/audits-reports-summary', [SuperAdminSummaryController::class, 'auditsReportsSummary'])->name('audits_reports.summary');
    Route::get('/tasks-summary', [SuperAdminSummaryController::class, 'tasksSummary'])->name('tasks.summary');
    Route::get('/projects-summary', [SuperAdminSummaryController::class, 'projectsSummary'])->name('projects.summary');
    Route::get('/settings-overview', [SuperAdminSummaryController::class, 'settingsOverview'])->name('settings.overview');

    // Holiday Information (Read-Only for Super Admin)
    Route::get('/holidays', [AdminHolidayController::class, 'index'])->name('holidays.index');
    Route::get('/holidays/events', [AdminHolidayController::class, 'calendarEvents'])->name('holidays.events');
    Route::get('/holidays/{holiday}', [AdminHolidayController::class, 'show'])->name('holidays.show');
});

// STAFF ROUTES (Strictly Read-Only Monitoring)
Route::middleware(['auth', 'role:staff', 'staff.readonly'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');

    // Holiday Calendar (View only)
    Route::get('holidays', [AdminHolidayController::class, 'index'])->name('holidays.index');
    Route::get('holidays/events', [AdminHolidayController::class, 'calendarEvents'])->name('holidays.events');
    Route::get('holidays/{holiday}', [AdminHolidayController::class, 'show'])->name('holidays.show');

    // Employees (View only)
    Route::get('employees', [StaffEmployeeController::class, 'index'])->name('employees.index');
    Route::get('employees/{employee}', [StaffEmployeeController::class, 'show'])->name('employees.show');

    // Attendance (View only)
    Route::get('attendance', [StaffAttendanceController::class, 'index'])->name('attendance.index');
    Route::get('attendance/day-shift', [StaffAttendanceController::class, 'dayShift'])->name('attendance.dayShift');
    Route::get('attendance/night-shift', [StaffAttendanceController::class, 'nightShift'])->name('attendance.nightShift');
    Route::get('attendance/{attendance}', [StaffAttendanceController::class, 'show'])->name('attendance.show');

    // Leave (View only)
    Route::get('leave', [StaffLeaveController::class, 'index'])->name('leave.index');

    // Overtime (View only)
    Route::get('overtime', [StaffOvertimeController::class, 'index'])->name('overtime.index');

    // Remote / Extra Work (View only)
    Route::get('extra-work', [StaffExtraWorkController::class, 'index'])->name('extra-work.index');
    Route::get('extra-work/{extraWork}', [StaffExtraWorkController::class, 'show'])->name('extra-work.show');

    // Reports (View only)
    Route::get('reports', [StaffReportController::class, 'index'])->name('reports.index');
    Route::get('reports/monthly', [StaffReportController::class, 'monthly'])->name('reports.monthly');
});

// EMPLOYEE ROUTES (Personal Read-Only Access + Own Clock/Leave Request)
Route::middleware(['auth', 'role:employee'])->prefix('employee')->name('employee.')->group(function () {
    Route::get('/dashboard', [EmployeeDashboardController::class, 'index'])->name('dashboard');
    Route::post('/clock-in', [EmployeeDashboardController::class, 'clockIn'])->name('clockIn')->middleware('throttle:30,1');
    Route::post('/clock-out', [EmployeeDashboardController::class, 'clockOut'])->name('clockOut')->middleware('throttle:30,1');

    // Advance Late Arrival Requests
    Route::get('/late-arrival-requests', [EmployeeLateArrivalRequestController::class, 'index'])->name('late-arrival-requests.index');
    Route::post('/late-arrival-requests', [EmployeeLateArrivalRequestController::class, 'store'])->name('late-arrival-requests.store');
    Route::patch('/late-arrival-requests/{lateArrivalRequest}/cancel', [EmployeeLateArrivalRequestController::class, 'cancel'])->name('late-arrival-requests.cancel');
    Route::get('/late-arrival-requests/{lateArrivalRequest}/attachment', [EmployeeLateArrivalRequestController::class, 'attachment'])->name('late-arrival-requests.attachment');

    Route::get('/attendance', [EmployeeAttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/{attendance}/late-reason', [EmployeeAttendanceController::class, 'submitLateReason'])->name('attendance.submitLateReason');
    Route::get('/monthly-summary', [EmployeeAttendanceController::class, 'monthlySummary'])->name('attendance.monthlySummary');
    Route::get('/shift', [EmployeeShiftController::class, 'index'])->name('shift.index');
    Route::get('/holidays', [AdminHolidayController::class, 'index'])->name('holidays.index');
    Route::get('/holidays/events', [AdminHolidayController::class, 'calendarEvents'])->name('holidays.events');
    Route::get('/holidays/{holiday}', [AdminHolidayController::class, 'show'])->name('holidays.show');
    Route::get('/leave', [EmployeeLeaveController::class, 'index'])->name('leave.index');
    Route::post('/leave', [EmployeeLeaveController::class, 'store'])->name('leave.store');
    Route::delete('/leave/{leave}', [EmployeeLeaveController::class, 'destroy'])->name('leave.destroy');
    Route::get('/overtime', [EmployeeOvertimeController::class, 'index'])->name('overtime.index');
    Route::get('/extra-work', [EmployeeExtraWorkController::class, 'index'])->name('extra-work.index');
    Route::post('/extra-work', [EmployeeExtraWorkController::class, 'store'])->name('extra-work.store');
    Route::get('/profile', [EmployeeProfileController::class, 'index'])->name('profile.index');
    Route::post('/profile', [EmployeeProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/remove-photo', [EmployeeProfileController::class, 'removePhoto'])->name('profile.removePhoto');
});

// TASK TRACKER & PROJECT MANAGEMENT MODULE (Integrated)
Route::middleware(['auth', 'super_admin.readonly'])->prefix('tasks')->name('tasktracker.')->group(function () {
    Route::get('/', [TaskDashboardController::class, 'index'])->name('dashboard');
    Route::get('/my-tasks', [MyTasksController::class, 'index'])->name('my-tasks');
    Route::get('/my-projects', [MyTasksController::class, 'myProjects'])->name('my-projects');
    Route::get('/workload', [TeamWorkloadController::class, 'index'])->name('workload');
    Route::get('/reports', [TaskReportController::class, 'index'])->name('reports');
    Route::get('/reports/export', [TaskReportController::class, 'exportCsv'])->name('reports.export');
    Route::get('/reports/monthly-summary', [TaskReportController::class, 'monthlySummary'])->name('reports.monthly-summary');
    Route::get('/reports/monthly-summary/export', [TaskReportController::class, 'exportMonthlySummaryCsv'])->name('reports.monthly-summary-export');

    // Projects Management
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    Route::post('/projects/{project}/archive', [ProjectController::class, 'toggleArchive'])->name('projects.toggleArchive');

    // Task Items Management
    Route::get('/items', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/items/create', [TaskController::class, 'create'])->name('tasks.create');
    Route::post('/items', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('/items/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::get('/items/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
    Route::put('/items/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('/items/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::patch('/items/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.updateStatus');
    Route::post('/items/{task}/comments', [TaskController::class, 'addComment'])->name('tasks.addComment');
    Route::post('/items/{task}/attachments', [TaskController::class, 'uploadAttachment'])->name('tasks.uploadAttachment');
    Route::get('/attachments/{attachment}/download', [TaskController::class, 'downloadAttachment'])->name('tasks.downloadAttachment');
});

// LOCAL/TESTING EMAIL PREVIEWS
if (app()->environment('local', 'testing')) {
    Route::get('/mail-preview/password-reset', function () {
        $user = User::first() ?? new User([
            'name' => 'Sadeepa Sewmini',
            'email' => 'sadeepa@inscript.lk',
            'role' => 'admin',
        ]);

        return (new PasswordResetOtpMail($user, '482910', 5))->render();
    })->name('mail.preview.password_reset');

    Route::get('/mail-preview/leave-requested', function () {
        $employee = Employee::first() ?? new Employee([
            'full_name' => 'Sadeepa Sewmini',
            'employee_id' => 'EMP-005',
            'job_position' => 'Web Dev',
        ]);

        $leaveType = LeaveType::first() ?? new LeaveType([
            'name' => 'Annual Leave',
        ]);

        $leave = new LeaveRequest([
            'start_date' => '2026-11-24',
            'end_date' => '2026-11-24',
            'days' => 1,
            'reason' => 'Attending family medical appointment.',
            'status' => 'pending',
            'created_at' => '2026-11-23 10:26:00',
        ]);
        $leave->setRelation('employee', $employee);
        $leave->setRelation('leaveType', $leaveType);

        return (new LeaveRequestSubmittedMail($leave, 'Sadeepa (Self)'))->render();
    })->name('mail.preview.leave_requested');
}
