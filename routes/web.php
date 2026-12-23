<?php

use App\Http\Controllers\ApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HandoverReceiptController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

// Public landing page
Route::get('/', [PageController::class, 'landing'])->name('home');
Route::get('/bukti-serah-terima/{token}', [HandoverReceiptController::class, 'show'])
    ->whereUuid('token')
    ->name('handover.receipt');

// Guest-only authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
});

// Authenticated main application screens (guests redirected to /login)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/portal', [PageController::class, 'portal'])->name('portal');
    Route::get('/peta', [PageController::class, 'map'])->name('peta');
    Route::get('/laporan', [PageController::class, 'reportPublic'])->name('laporan');
    Route::get('/dashboard', [PageController::class, 'dashboard'])->name('dashboard');
    Route::get('/intake', [PageController::class, 'intake'])->name('intake');
    Route::get('/inventaris', [PageController::class, 'inventaris'])->name('inventaris');
    Route::get('/inventaris/export-csv', [PageController::class, 'exportInventoryCsv'])->name('inventaris.csv');
    Route::get('/alokasi', [PageController::class, 'alokasi'])->name('alokasi');
    Route::get('/verifikasi', [PageController::class, 'verifikasi'])->name('verifikasi');
    Route::get('/approval', [PageController::class, 'approval'])->name('approval');
    Route::get('/laporan/draft', [PageController::class, 'reportDraft'])->name('laporan.draft');
});

// API endpoints sharing encrypted HttpOnly session cookie + CSRF (PRD v2.1 §5.6)
Route::prefix('api')->group(function () {
    // Public lightweight read/bootstrap endpoints
    Route::get('/demo/bootstrap', [ApiController::class, 'bootstrap']);
    Route::get('/public/overview', [ApiController::class, 'publicOverview']);

    // Protected main feature API endpoints (401 JSON when unauthenticated)
    Route::middleware('auth')->group(function () {
        Route::post('/demo/reset', [ApiController::class, 'resetDemo']);
        Route::post('/demo/role', [ApiController::class, 'switchRole']);
        Route::get('/map/live', [ApiController::class, 'mapLive']);
        Route::get('/map/reverse-geocode', [ApiController::class, 'reverseGeocode'])->middleware('throttle:60,1');

        Route::middleware('demo.role:VOLUNTEER,COORDINATOR')->group(function () {
            Route::get('/internal/state', [ApiController::class, 'internalState']);
            Route::post('/intake/parse', [ApiController::class, 'parseIntake'])->middleware('throttle:20,1');
            Route::post('/intake/commit', [ApiController::class, 'commitIntake']);
            Route::post('/catalog', [ApiController::class, 'storeCatalog']);
            Route::post('/inventory/verify-incoming', [ApiController::class, 'verifyIncoming']);
            Route::patch('/inventory/{id}', [ApiController::class, 'updateInventory'])->whereNumber('id');
            Route::post('/allocations/items/{id}/execute', [ApiController::class, 'executeAllocation'])->whereNumber('id');
        });

        Route::middleware('demo.role:COORDINATOR')->group(function () {
            Route::post('/donations/{id}/cancel', [ApiController::class, 'cancelDonation'])->whereNumber('id');
            Route::post('/allocations/run', [ApiController::class, 'runAllocation'])->middleware('throttle:20,1');
            Route::post('/allocations/ask-ai', [ApiController::class, 'askAiAdvisor']);
            Route::post('/allocations/items/{id}/decision', [ApiController::class, 'decideAllocation'])->whereNumber('id');
            Route::post('/reports/draft', [ApiController::class, 'createReportDraft']);
            Route::post('/reports/{id}/publish', [ApiController::class, 'publishReport'])->whereNumber('id');
        });
    });
});
