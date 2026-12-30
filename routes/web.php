<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ItemController;
use App\Http\Controllers\Web\MediaController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\SyncController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'apiBaseUrl' => url('/api/v1'),
        'docsUrl' => url('/docs/api'),
        'appVersion' => config('scramble.info.version', '1.0.0'),
        'isAdminAuthenticated' => Auth::check() && (Auth::user()?->isAdmin() ?? false),
    ]);
})->name('home');

Route::prefix('downloads')->name('downloads.')->group(function (): void {
    Route::get('/postman-collection.json', function () {
        $path = base_path('docs/Kelola.postman_collection.json');
        abort_unless(is_file($path), 404);

        return response()->download($path, 'Kelola.postman_collection.json', [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    })->name('postman-collection');

    Route::get('/postman-environment.json', function () {
        $path = base_path('docs/Kelola.postman_environment.json');
        abort_unless(is_file($path), 404);

        $env = json_decode((string) file_get_contents($path), true) ?? [];
        $activeBaseUrl = url('/api/v1');
        $isProduction = ! str_contains($activeBaseUrl, 'localhost') && ! str_contains($activeBaseUrl, '127.0.0.1');

        $env['name'] = $isProduction ? 'Kelola - Kelas (Production)' : 'Kelola - Local';
        if (isset($env['values']) && is_array($env['values'])) {
            foreach ($env['values'] as &$entry) {
                $key = $entry['key'] ?? null;
                if ($key === 'base_url') {
                    $entry['value'] = $activeBaseUrl;
                } elseif (in_array($key, ['auth_token', 'user_email', 'user_password'], true)) {
                    $entry['value'] = '';
                }
            }
            unset($entry);
        }

        return response(
            json_encode($env, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            200,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="Kelola.postman_environment.json"',
            ],
        );
    })->name('postman-environment');

    Route::get('/openapi.json', function () {
        $path = base_path('docs/openapi.json');
        abort_unless(is_file($path), 404);

        return response()->download($path, 'kelola-openapi-v1.json', [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    })->name('openapi');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active', 'role:admin'])
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/items', [ItemController::class, 'index'])->name('items.index');
        Route::post('/items', [ItemController::class, 'store'])->name('items.store');
        Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/media', [MediaController::class, 'index'])->name('media.index');
        Route::post('/media', [MediaController::class, 'store'])->name('media.store');
        Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications', [NotificationController::class, 'store'])->name('notifications.store');

        Route::get('/sync', SyncController::class)->name('sync.index');
    });
