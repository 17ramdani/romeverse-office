<?php

use App\Http\Controllers\Api\OfficeApiController;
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
});
