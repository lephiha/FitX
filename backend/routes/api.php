<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::prefix('v1')->group(function () {
    
    // --- Public Authentication ---
    Route::post('auth/login', [App\Http\Controllers\Api\V1\AuthController::class, 'login']);

    // --- JWT Authenticated Routes ---
    Route::middleware('auth:api')->group(function () {
        
        // --- Auth Utility ---
        Route::post('auth/logout', [App\Http\Controllers\Api\V1\AuthController::class, 'logout']);
        Route::post('auth/refresh', [App\Http\Controllers\Api\V1\AuthController::class, 'refresh']);
        Route::get('auth/me', [App\Http\Controllers\Api\V1\AuthController::class, 'me']);

        // --- Super Admin Only ---
        Route::middleware('role:super_admin')->group(function () {
            Route::apiResource('branches', App\Http\Controllers\Api\V1\BranchController::class);
        });

        // --- Branch Data Isolated Area (For Manager/Coach/Member) ---
        Route::middleware('branch.isolation')->group(function () {
            
            // Member Read Operations (Accessible by Coach as well)
            Route::middleware('role:super_admin,manager,coach')->group(function () {
                Route::get('members', [App\Http\Controllers\Api\V1\MemberController::class, 'index']);
                Route::get('members/{member}', [App\Http\Controllers\Api\V1\MemberController::class, 'show']);
            });

            // Managers & Super Admins (Management Operations)
            Route::middleware('role:super_admin,manager')->group(function () {
                Route::post('users/{user}/activate', [App\Http\Controllers\Api\V1\UserController::class, 'activate']);
                Route::post('users/{user}/deactivate', [App\Http\Controllers\Api\V1\UserController::class, 'deactivate']);
                Route::post('users/{user}/reset-password', [App\Http\Controllers\Api\V1\UserController::class, 'resetPassword']);
                Route::post('users/{user}/assign-role', [App\Http\Controllers\Api\V1\UserController::class, 'assignRole']);
                Route::post('users/{user}/assign-branch', [App\Http\Controllers\Api\V1\UserController::class, 'assignBranch']);
                Route::apiResource('users', App\Http\Controllers\Api\V1\UserController::class);
                Route::post('members', [App\Http\Controllers\Api\V1\MemberController::class, 'store']);
                Route::put('members/{member}', [App\Http\Controllers\Api\V1\MemberController::class, 'update']);
                Route::delete('members/{member}', [App\Http\Controllers\Api\V1\MemberController::class, 'destroy']);
                Route::post('members/{member}/assign-coach', [App\Http\Controllers\Api\V1\MemberController::class, 'assignCoach']);
                Route::apiResource('packages', App\Http\Controllers\Api\V1\PackageController::class);
                Route::apiResource('contracts', App\Http\Controllers\Api\V1\ContractController::class);
                Route::post('contracts/{contract}/pause', [App\Http\Controllers\Api\V1\ContractController::class, 'pause']);

                // Coach Management
                Route::post('coaches/{coach}/activate', [App\Http\Controllers\Api\V1\CoachController::class, 'activate']);
                Route::post('coaches/{coach}/deactivate', [App\Http\Controllers\Api\V1\CoachController::class, 'deactivate']);
                Route::apiResource('coaches', App\Http\Controllers\Api\V1\CoachController::class)->except(['index', 'show']);
            });

            // Booking & Attendance (All authenticated roles)
            Route::middleware('role:super_admin,manager,coach,member')->group(function () {
                Route::apiResource('coaches', App\Http\Controllers\Api\V1\CoachController::class)->only(['index', 'show']);
                Route::apiResource('bookings', App\Http\Controllers\Api\V1\BookingController::class);
                Route::put('bookings/{booking}/status', [App\Http\Controllers\Api\V1\BookingController::class, 'updateStatus']);
                Route::put('bookings/{booking}/attendance', [App\Http\Controllers\Api\V1\BookingController::class, 'markAttendance']);
                Route::get('coaches/{coach}/available-slots', [App\Http\Controllers\Api\V1\BookingController::class, 'availableSlots']);
            });

            // Body Measurements & Progress (Coaches & Members)
            Route::middleware('role:super_admin,manager,coach,member')->group(function () {
                Route::get('members/{member}/progress', [App\Http\Controllers\Api\V1\ProgressController::class, 'index']);
                Route::post('members/{member}/progress', [App\Http\Controllers\Api\V1\ProgressController::class, 'store'])
                     ->middleware('role:super_admin,manager,coach'); // Only coach, manager or super_admin can record measurements
            });
        });
    });
});
