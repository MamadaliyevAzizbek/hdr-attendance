<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExtraPayController;
use App\Http\Controllers\FaceAttendanceController;
use App\Http\Controllers\LiveAttendanceController;
use App\Http\Controllers\ManualAttendanceController;
use App\Http\Controllers\MonthlyReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\WorkScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('dashboard/attendance-tbody', [DashboardController::class, 'todayAttendanceTbody'])->name('dashboard.attendance.tbody');

    Route::get('employees/{employee}/avans', [EmployeeController::class, 'avansEdit'])->name('employees.avans.edit');
    Route::put('employees/{employee}/avans', [EmployeeController::class, 'avansUpdate'])->name('employees.avans.update');
    Route::post('employees/{employee}/payments', [EmployeeController::class, 'storePayment'])->name('employees.payments.store');
    Route::delete('employees/{employee}/payments/{payment}', [EmployeeController::class, 'destroyPayment'])->name('employees.payments.destroy');
    Route::post('employees/{employee}/face', [FaceAttendanceController::class, 'storeEmployeeFace'])->name('employees.face.store');
    Route::delete('employees/{employee}/face', [FaceAttendanceController::class, 'destroyEmployeeFace'])->name('employees.face.destroy');
    Route::resource('employees', EmployeeController::class);
    Route::resource('work-schedules', WorkScheduleController::class)->except(['show']);

    Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('attendance/today', [AttendanceController::class, 'today'])->name('attendance.today');
    Route::get('attendance/live', [LiveAttendanceController::class, 'index'])->name('attendance.live');
    Route::get('attendance/live/data', [LiveAttendanceController::class, 'data'])->name('attendance.live.data');
    Route::get('attendance/face', [FaceAttendanceController::class, 'index'])->name('attendance.face');
    Route::post('attendance/face/identify', [FaceAttendanceController::class, 'identify'])->name('attendance.face.identify');
    Route::post('attendance/face/record', [FaceAttendanceController::class, 'record'])->name('attendance.face.record');
    Route::post('attendance/manual', [ManualAttendanceController::class, 'store'])->name('attendance.manual.store');
    Route::get('attendance/extra-pay/eligible', [ExtraPayController::class, 'eligible'])->name('attendance.extra-pay.eligible');
    Route::post('attendance/extra-pay/start', [ExtraPayController::class, 'start'])->name('attendance.extra-pay.start');
    Route::post('attendance/extra-pay/{extraPaySession}/settle', [ExtraPayController::class, 'settle'])->name('attendance.extra-pay.settle');

    Route::get('reports/monthly', [MonthlyReportController::class, 'index'])->name('reports.monthly');
    Route::post('reports/monthly/recalculate', [MonthlyReportController::class, 'recalculate'])->name('reports.monthly.recalculate');
});
