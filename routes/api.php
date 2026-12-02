<?php

use App\Http\Controllers\Api\OfficeApiController;
use App\Http\Controllers\Api\RunnerController;
use App\Http\Middleware\OfficeApiToken;
use Illuminate\Support\Facades\Route;

// Baca: terbuka (dipakai halaman 3D).
Route::get('/office', [OfficeApiController::class, 'scene']);
Route::get('/agents', [OfficeApiController::class, 'agents']);
Route::get('/agents/{agent}', [OfficeApiController::class, 'agent']);
Route::get('/jobdesk', [OfficeApiController::class, 'jobdesk']);
Route::get('/agents/{agent}/jobdesk', [OfficeApiController::class, 'agentJobdesk']);

// Tulis: untuk Hermes / agent eksternal, wajib Bearer token.
Route::middleware(OfficeApiToken::class)->group(function () {
    Route::patch('/agents/{agent}', [OfficeApiController::class, 'update']);

    // Runner agent (Fase 2: Claude Code) — perintah, rencana, tugas, kuota, laporan.
    Route::prefix('hq')->group(function () {
        Route::post('/runner/boot', [RunnerController::class, 'boot']);
        Route::get('/tasks/{task}', [RunnerController::class, 'status']);
        Route::get('/commands/drafts', [RunnerController::class, 'drafts']);
        Route::post('/commands/{command}/plan', [RunnerController::class, 'plan']);
        Route::post('/commands/{command}/repo', [RunnerController::class, 'repo']);
        Route::get('/queue/next', [RunnerController::class, 'next']);
        Route::post('/tasks/{task}/start', [RunnerController::class, 'start']);
        Route::post('/tasks/{task}/log', [RunnerController::class, 'log']);
        Route::post('/tasks/{task}/finish', [RunnerController::class, 'finish']);
        Route::post('/tasks/{task}/quota-wait', [RunnerController::class, 'quotaWait']);
        Route::post('/quota', [RunnerController::class, 'quota']);
        Route::post('/reports', [RunnerController::class, 'report']);
    });
});
