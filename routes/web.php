<?php

use App\Http\Controllers\ApiController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

// Public & shared screens (PRD v2.1 Screens 01 - 10)
Route::get('/', [PageController::class, 'portal'])->name('portal');
Route::get('/peta', [PageController::class, 'map'])->name('peta');
Route::get('/laporan', [PageController::class, 'reportPublic'])->name('laporan');

// Internal screens (guarded UI messaging + strict server-side API guards)
Route::get('/dashboard', [PageController::class, 'dashboard'])->name('dashboard');
Route::get('/intake', [PageController::class, 'intake'])->name('intake');
Route::get('/inventaris', [PageController::class, 'inventaris'])->name('inventaris');
Route::get('/inventaris/export-csv', [PageController::class, 'exportInventoryCsv'])->name('inventaris.csv');
Route::get('/alokasi', [PageController::class, 'alokasi'])->name('alokasi');
Route::get('/verifikasi', [PageController::class, 'verifikasi'])->name('verifikasi');
Route::get('/approval', [PageController::class, 'approval'])->name('approval');
Route::get('/laporan/draft', [PageController::class, 'reportDraft'])->name('laporan.draft');

// API endpoints sharing encrypted HttpOnly session cookie + CSRF (PRD v2.1 §5.6)
Route::prefix('api')->group(function () {
    Route::get('/demo/bootstrap', [ApiController::class, 'bootstrap']);
    Route::post('/demo/reset', [ApiController::class, 'resetDemo']);
    Route::post('/demo/role', [ApiController::class, 'switchRole']);
    Route::get('/public/overview', [ApiController::class, 'publicOverview']);
    Route::get('/map/live', [ApiController::class, 'mapLive']);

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
