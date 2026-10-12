<?php

use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EmployeeController as AdminEmployeeController;
use App\Http\Controllers\Admin\ExtraWorkController as AdminExtraWorkController;
use App\Http\Controllers\Admin\LeaveController as AdminLeaveController;
use App\Http\Controllers\Admin\OvertimeController as AdminOvertimeController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\ShiftController as AdminShiftController;
use App\Http\Controllers\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Employee\AttendanceController as EmployeeAttendanceController;
use App\Http\Controllers\Employee\DashboardController as EmployeeDashboardController;
use App\Http\Controllers\Employee\ExtraWorkController as EmployeeExtraWorkController;
use App\Http\Controllers\Employee\LeaveController as EmployeeLeaveController;
use App\Http\Controllers\Employee\OvertimeController as EmployeeOvertimeController;
use App\Http\Controllers\Employee\ProfileController as EmployeeProfileController;
use App\Http\Controllers\Employee\ShiftController as EmployeeShiftController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Staff\AttendanceController as StaffAttendanceController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\EmployeeController as StaffEmployeeController;
use App\Http\Controllers\Staff\ExtraWorkController as StaffExtraWorkController;
use App\Http\Controllers\Staff\LeaveController as StaffLeaveController;
use App\Http\Controllers\Staff\OvertimeController as StaffOvertimeController;
use App\Http\Controllers\Staff\ReportController as StaffReportController;
use Illuminate\Support\Facades\Route;

// Guest Routes
Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated Shared Routes
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');
});

// ADMIN ROUTES (Full CRUD)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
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
    Route::resource('attendance', AdminAttendanceController::class);

    // Leave Management
    Route::patch('leave/{leave}/status', [AdminLeaveController::class, 'updateStatus'])->name('leave.updateStatus');
    Route::resource('leave', AdminLeaveController::class)->only(['index', 'store', 'destroy']);

    // Overtime Management
    Route::patch('overtime/{overtime}/status', [AdminOvertimeController::class, 'updateStatus'])->name('overtime.updateStatus');
    Route::resource('overtime', AdminOvertimeController::class)->only(['index', 'store', 'destroy']);

    // Remote / Extra Work Management
    Route::patch('extra-work/{extraWork}/status', [AdminExtraWorkController::class, 'updateStatus'])->name('extra-work.updateStatus');
    Route::resource('extra-work', AdminExtraWorkController::class)->only(['index', 'store', 'destroy']);

    // Reports & Exports
    Route::get('reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('reports/monthly', [AdminReportController::class, 'monthly'])->name('reports.monthly');
    Route::get('reports/monthly/export', [AdminReportController::class, 'exportMonthly'])->name('reports.monthly.export');
    Route::get('reports/analytics', [AdminReportController::class, 'employeeAnalytics'])->name('reports.analytics');
    Route::get('reports/export', [AdminReportController::class, 'export'])->name('reports.export');

    // Settings
    Route::get('settings', [AdminSettingController::class, 'index'])->name('settings.index');
    Route::post('settings', [AdminSettingController::class, 'update'])->name('settings.update');
});

// STAFF ROUTES (Strictly Read-Only Monitoring)
Route::middleware(['auth', 'role:staff', 'staff.readonly'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');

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
    Route::post('/clock-in', [EmployeeDashboardController::class, 'clockIn'])->name('clockIn');
    Route::post('/clock-out', [EmployeeDashboardController::class, 'clockOut'])->name('clockOut');

    Route::get('/attendance', [EmployeeAttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/monthly-summary', [EmployeeAttendanceController::class, 'monthlySummary'])->name('attendance.monthlySummary');
    Route::get('/shift', [EmployeeShiftController::class, 'index'])->name('shift.index');
    Route::get('/leave', [EmployeeLeaveController::class, 'index'])->name('leave.index');
    Route::post('/leave', [EmployeeLeaveController::class, 'store'])->name('leave.store');
    Route::get('/overtime', [EmployeeOvertimeController::class, 'index'])->name('overtime.index');
    Route::get('/extra-work', [EmployeeExtraWorkController::class, 'index'])->name('extra-work.index');
    Route::post('/extra-work', [EmployeeExtraWorkController::class, 'store'])->name('extra-work.store');
    Route::get('/profile', [EmployeeProfileController::class, 'index'])->name('profile.index');
    Route::post('/profile', [EmployeeProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/remove-photo', [EmployeeProfileController::class, 'removePhoto'])->name('profile.removePhoto');
});
