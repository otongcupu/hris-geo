<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\{AuthApiController, PresenceApiController, LeaveApiController, OvertimeApiController, TripApiController, PayrollApiController, ProfileApiController, MasterApiController};

Route::prefix('v1')->group(function () {
    // Auth
    Route::post('auth/login',  [AuthApiController::class, 'login'])->middleware('throttle:api');
    Route::post('auth/logout', [AuthApiController::class, 'logout'])->middleware('auth:sanctum');

    // Profile
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthApiController::class, 'me']);

        // Presence
        Route::get('presence/today', [PresenceApiController::class, 'today']);
        Route::post('presence/tap',  [PresenceApiController::class, 'tap']); // multipart (photo, lat, lng)
        Route::get('presences',      [PresenceApiController::class, 'history']); // ?from&to&status&page
        Route::get('presence-codes', [MasterApiController::class, 'presenceCodes']);
        Route::get('locations/allowed', [PresenceApiController::class, 'allowedLocations']);

        // Leaves
        Route::get('leaves',       [LeaveApiController::class, 'index']);
        Route::post('leaves',      [LeaveApiController::class, 'store']);     // CT/CK + H-7
        Route::put('leaves/{id}',  [LeaveApiController::class, 'update']);    // kalau pending
        Route::put('leaves/{id}/cancel', [LeaveApiController::class, 'cancel']);

        // Overtime
        Route::get('overtimes',       [OvertimeApiController::class, 'index']);
        Route::post('overtimes',      [OvertimeApiController::class, 'store']); // same-day only
        // HR/Admin only:
        Route::put('overtimes/{id}/approve', [OvertimeApiController::class, 'approve'])->middleware('ensure.role:admin,hr');
        Route::put('overtimes/{id}/reject',  [OvertimeApiController::class, 'reject'])->middleware('ensure.role:admin,hr');

        // Trips
        Route::get('trip-rates', [TripApiController::class, 'rates']);
        Route::get('trips',      [TripApiController::class, 'index']);
        Route::post('trips',     [TripApiController::class, 'store']);
        Route::put('trips/{id}/approve', [TripApiController::class, 'approve'])->middleware('ensure.role:admin,hr');
        Route::put('trips/{id}/reject',  [TripApiController::class, 'reject'])->middleware('ensure.role:admin,hr');

        // Payroll (read-only untuk employee)
        Route::get('payroll/periods',   [PayrollApiController::class, 'periods']);   // daftar periode 16–15
        Route::get('payslips',          [PayrollApiController::class, 'index']);     // list payslip saya
        Route::get('payslips/{id}',     [PayrollApiController::class, 'show']);      // detail + items

        // Profile
        Route::get('profile', [ProfileApiController::class, 'show']);  // data karyawan + sisa cuti
    });

    // Master refs (tak butuh auth bila perlu)
    Route::get('config', [MasterApiController::class, 'config']); // window CI/CO, timezone
});
