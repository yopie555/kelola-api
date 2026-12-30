<?php

use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\AdminNotificationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\ItemController;
use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SyncController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function (): void {
    Route::get('/health', HealthController::class)->name('api.v1.health');

    Route::prefix('auth')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:login')
            ->name('api.v1.auth.register');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:login')
            ->name('api.v1.auth.login');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
            ->middleware('throttle:login')
            ->name('api.v1.auth.forgot-password');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])
            ->middleware('throttle:login')
            ->name('api.v1.auth.reset-password');

        Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
            Route::delete('/tokens', [AuthController::class, 'revokeTokens'])->name('api.v1.auth.tokens.revoke');
            Route::get('/me', [AuthController::class, 'me'])->name('api.v1.auth.me');
            Route::put('/profile', [AuthController::class, 'updateProfile'])->name('api.v1.auth.profile');
            Route::put('/password', [AuthController::class, 'updatePassword'])->name('api.v1.auth.password');
        });
    });

    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        // Users & Roles (Admin)
        Route::middleware('role:admin')->group(function (): void {
            Route::apiResource('users', UserController::class)->names('api.v1.users');
            Route::get('/roles', RoleController::class)->name('api.v1.roles.index');
            Route::get('/admin/notifications', [AdminNotificationController::class, 'index'])->name('api.v1.admin.notifications.index');
            Route::post('/admin/notifications', [AdminNotificationController::class, 'store'])->name('api.v1.admin.notifications.send');
        });

        // Categories
        Route::get('/categories', [CategoryController::class, 'index'])->name('api.v1.categories.index');
        Route::get('/categories/{category}', [CategoryController::class, 'show'])->name('api.v1.categories.show');
        Route::middleware('role:admin')->group(function (): void {
            Route::post('/categories', [CategoryController::class, 'store'])->name('api.v1.categories.store');
            Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('api.v1.categories.update');
            Route::patch('/categories/{category}', [CategoryController::class, 'update'])->name('api.v1.categories.patch');
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('api.v1.categories.destroy');
        });

        // Items
        Route::apiResource('items', ItemController::class)->names('api.v1.items');

        // Media
        Route::get('/media', [MediaController::class, 'index'])->name('api.v1.media.index');
        Route::post('/media', [MediaController::class, 'store'])->name('api.v1.media.store');
        Route::get('/media/{media}', [MediaController::class, 'show'])->name('api.v1.media.show');
        Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('api.v1.media.destroy');

        // Device tokens & Notifications
        Route::post('/device-tokens', [DeviceTokenController::class, 'store'])->name('api.v1.device-tokens.store');
        Route::delete('/device-tokens/{deviceToken}', [DeviceTokenController::class, 'destroy'])->name('api.v1.device-tokens.destroy');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('api.v1.notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('api.v1.notifications.read-all');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('api.v1.notifications.read');

        // Sync & Activities
        Route::get('/sync', [SyncController::class, 'pull'])->name('api.v1.sync.pull');
        Route::post('/sync', [SyncController::class, 'push'])->name('api.v1.sync.push');
        Route::get('/sync/logs', [SyncController::class, 'logs'])->name('api.v1.sync.logs');
        Route::get('/activities', ActivityController::class)->name('api.v1.activities.index');

        // Dashboard
        Route::get('/dashboard', DashboardController::class)->name('api.v1.dashboard');
    });
});
