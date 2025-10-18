<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DivisionController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\WorkGroupController;
use App\Http\Controllers\WorkShiftController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PresenceCodeController;
use App\Http\Controllers\PresenceController;
use App\Http\Controllers\PresenceHistoryController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\AttendanceAdjustmentController;
use App\Http\Controllers\BusinessTripRateController;
use App\Http\Controllers\BusinessTripController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\OvertimeController;
use App\Http\Controllers\PayrollEntryController;

Route::get('/', function () {
    //return view('welcome');
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn() => view('dashboard'))->name('dashboard');
    Route::resource('divisions', DivisionController::class);
    Route::resource('cities', CityController::class);
    Route::resource('locations', LocationController::class);
    Route::resource('work-groups', WorkGroupController::class);
    Route::resource('work-shifts', WorkShiftController::class);
    Route::resource('holidays', HolidayController::class);
    Route::resource('employees', EmployeeController::class);
    Route::resource('presence-codes', PresenceCodeController::class)->only(['index']);
    Route::resource('adjustments', AttendanceAdjustmentController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
    Route::resource('trip-rates', BusinessTripRateController::class); // admin-only guard di controller
    Route::resource('trips', BusinessTripController::class);
    Route::put('trips/{trip}/approve', [BusinessTripController::class, 'approve'])->name('trips.approve');
    Route::put('trips/{trip}/reject',  [BusinessTripController::class, 'reject'])->name('trips.reject');
    Route::get('payroll/periods', [PayrollController::class, 'periods'])->name('payroll.periods');
    Route::get('payroll/periods/create', [PayrollController::class, 'createPeriod'])->name('payroll.periods.create');
    Route::post('payroll/periods', [PayrollController::class, 'storePeriod'])->name('payroll.periods.store');
    Route::get('payroll/{period}/payslips', [PayrollController::class, 'payslips'])->name('payroll.payslips');
    Route::get('payroll/{period}/payslips/{payslip}', [PayrollController::class, 'showPayslip'])->name('payroll.payslips.show');
    Route::put('payroll/{period}/payslips/{payslip}', [PayrollController::class, 'updatePayslip'])->name('payroll.payslips.update');
    // Attendance monthly
    Route::get('reports/attendance-monthly',        [ReportController::class, 'attendanceMonthly'])->name('reports.attendance.monthly');
    Route::get('reports/attendance-monthly.csv',    [ReportController::class, 'attendanceMonthlyCsv'])->name('reports.attendance.monthly.csv');
    // Payroll summary
    Route::get('reports/payroll',                   [ReportController::class, 'payrollSummary'])->name('reports.payroll.summary');
    Route::get('reports/payroll.csv',               [ReportController::class, 'payrollSummaryCsv'])->name('reports.payroll.summary.csv');
    Route::get('overtimes', [OvertimeController::class, 'index'])->name('overtimes.index');
    Route::get('overtimes/create', [OvertimeController::class, 'create'])->name('overtimes.create');
    Route::post('overtimes', [OvertimeController::class, 'store'])->name('overtimes.store');

    // Approvals
    Route::put('overtimes/{overtime}/approve', [OvertimeController::class, 'approve'])->name('overtimes.approve');
    Route::put('overtimes/{overtime}/reject',  [OvertimeController::class, 'reject'])->name('overtimes.reject');

    // (opsional) hapus/cancel
    Route::delete('overtimes/{overtime}', [OvertimeController::class, 'destroy'])->name('overtimes.destroy');
    Route::get('payroll/entry',  [PayrollEntryController::class, 'create'])->name('payroll.entry.create'); // HR/Admin
    Route::post('payroll/entry', [PayrollEntryController::class, 'store'])->name('payroll.entry.store');
});

Route::middleware(['auth', 'role:employee|hr|admin'])->group(function () {
    Route::get('presence/today', [PresenceController::class, 'today'])->name('presence.today');
    Route::post('presence/tap',   [PresenceController::class, 'tap'])->name('presence.tap');
    Route::get('presences', [PresenceHistoryController::class, 'index'])->name('presences.index'); // list+filter
    Route::get('presences/{presence}', [PresenceHistoryController::class, 'show'])->name('presences.show'); // detail
    Route::resource('leaves', LeaveRequestController::class);
    Route::put('leaves/{leaf}/approve', [LeaveRequestController::class, 'approve'])->name('leaves.approve');
    Route::put('leaves/{leaf}/reject',  [LeaveRequestController::class, 'reject'])->name('leaves.reject');
});

Route::middleware('auth')->group(function () {
    Route::get('/my-profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
