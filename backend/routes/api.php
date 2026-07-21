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

        // --- Dashboard Stats ---
        Route::get('dashboard/stats', [App\Http\Controllers\Api\V1\DashboardController::class, 'stats']);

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

            // Packages (Membership Plan) & Contracts (Membership) Read Operations
            Route::middleware('role:super_admin,manager,coach,member')->group(function () {
                Route::get('packages', [App\Http\Controllers\Api\V1\PackageController::class, 'index']);
                Route::get('packages/{package}', [App\Http\Controllers\Api\V1\PackageController::class, 'show']);
                Route::get('memberships', [App\Http\Controllers\Api\V1\MembershipController::class, 'index']);
                Route::get('memberships/{membership}', [App\Http\Controllers\Api\V1\MembershipController::class, 'show']);
            });

            // Check-ins (Accessible by Coach, Manager, Super Admin)
            Route::middleware('role:super_admin,manager,coach')->group(function () {
                Route::post('checkins', [App\Http\Controllers\Api\V1\CheckinController::class, 'store']);
                Route::get('checkins/history', [App\Http\Controllers\Api\V1\CheckinController::class, 'index']);
                Route::post('checkins/{checkin}/checkout', [App\Http\Controllers\Api\V1\CheckinController::class, 'checkout']);
            });

            // Managers & Super Admins (Management Operations)
            Route::middleware('role:super_admin,manager')->group(function () {
                Route::post('users/{user}/activate', [App\Http\Controllers\Api\V1\UserController::class, 'activate']);
                Route::post('users/{user}/deactivate', [App\Http\Controllers\Api\V1\UserController::class, 'deactivate']);
                Route::post('users/{user}/reset-password', [App\Http\Controllers\Api\V1\UserController::class, 'resetPassword']);
                Route::post('users/{user}/assign-role', [App\Http\Controllers\Api\V1\UserController::class, 'assignRole']);
                Route::post('users/{user}/assign-branch', [App\Http\Controllers\Api\V1\UserController::class, 'assignBranch']);
                Route::apiResource('users', App\Http\Controllers\Api\V1\UserController::class);
                
                // Members Mutations
                Route::post('members', [App\Http\Controllers\Api\V1\MemberController::class, 'store']);
                Route::put('members/{member}', [App\Http\Controllers\Api\V1\MemberController::class, 'update']);
                Route::delete('members/{member}', [App\Http\Controllers\Api\V1\MemberController::class, 'destroy']);
                Route::post('members/{member}/assign-coach', [App\Http\Controllers\Api\V1\MemberController::class, 'assignCoach']);
                
                // Membership Plans (Packages) Mutations
                Route::post('packages', [App\Http\Controllers\Api\V1\PackageController::class, 'store']);
                Route::put('packages/{package}', [App\Http\Controllers\Api\V1\PackageController::class, 'update']);
                Route::delete('packages/{package}', [App\Http\Controllers\Api\V1\PackageController::class, 'destroy']);
                
                // Memberships Mutations
                Route::post('memberships', [App\Http\Controllers\Api\V1\MembershipController::class, 'store']);
                Route::put('memberships/{membership}', [App\Http\Controllers\Api\V1\MembershipController::class, 'update']);
                Route::post('memberships/{membership}/renew', [App\Http\Controllers\Api\V1\MembershipController::class, 'renew']);
                Route::post('memberships/{membership}/freeze', [App\Http\Controllers\Api\V1\MembershipController::class, 'freeze']);
                Route::post('memberships/{membership}/unfreeze', [App\Http\Controllers\Api\V1\MembershipController::class, 'unfreeze']);
                Route::post('memberships/{membership}/cancel', [App\Http\Controllers\Api\V1\MembershipController::class, 'cancel']);
                Route::delete('memberships/{membership}', [App\Http\Controllers\Api\V1\MembershipController::class, 'destroy']);
                
                // Coach Management
                Route::post('coaches/{coach}/activate', [App\Http\Controllers\Api\V1\CoachController::class, 'activate']);
                Route::post('coaches/{coach}/deactivate', [App\Http\Controllers\Api\V1\CoachController::class, 'deactivate']);
                Route::apiResource('coaches', App\Http\Controllers\Api\V1\CoachController::class)->except(['index', 'show']);
            });

            // Coach Schedules Mutations
            Route::middleware('role:super_admin,manager,coach')->group(function () {
                Route::post('coaches/{coach}/schedules', [App\Http\Controllers\Api\V1\BookingController::class, 'register']);
                Route::delete('coaches/{coach}/schedules/{slot}', [App\Http\Controllers\Api\V1\BookingController::class, 'destroySlot']);
            });

            // Booking & Attendance (All authenticated roles)
            Route::middleware('role:super_admin,manager,coach,member')->group(function () {
                Route::apiResource('coaches', App\Http\Controllers\Api\V1\CoachController::class)->only(['index', 'show']);
                Route::apiResource('bookings', App\Http\Controllers\Api\V1\BookingController::class);
                Route::patch('bookings/{booking}/confirm', [App\Http\Controllers\Api\V1\BookingController::class, 'confirm']);
                Route::patch('bookings/{booking}/checkin', [App\Http\Controllers\Api\V1\BookingController::class, 'checkin']);
                Route::patch('bookings/{booking}/complete', [App\Http\Controllers\Api\V1\BookingController::class, 'complete']);
                Route::patch('bookings/{booking}/cancel', [App\Http\Controllers\Api\V1\BookingController::class, 'cancel']);
                Route::patch('bookings/{booking}/no-show', [App\Http\Controllers\Api\V1\BookingController::class, 'noShow']);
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
