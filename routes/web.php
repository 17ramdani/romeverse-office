<?php

use App\Http\Controllers\Hq;
use App\Http\Controllers\OfficeController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HQ — hq.romeverse.space (khusus Rome, login)
|--------------------------------------------------------------------------
| Didaftarkan lebih dulu supaya "/" di domain HQ tidak tertangkap rute publik.
*/
Route::domain(config('office.hq_domain'))->name('hq.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [Hq\AuthController::class, 'show'])->name('login');
        Route::post('/login', [Hq\AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [Hq\AuthController::class, 'logout'])->name('logout');

        Route::get('/', [Hq\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/live', [Hq\DashboardController::class, 'live'])->name('live');

        Route::get('/perintah', [Hq\CommandController::class, 'index'])->name('commands');
        Route::post('/perintah', [Hq\CommandController::class, 'store'])->name('commands.store');
        Route::get('/perintah/{command}', [Hq\CommandController::class, 'show'])->name('commands.show');
        Route::post('/perintah/{command}/setujui', [Hq\CommandController::class, 'approve'])->name('commands.approve');
        Route::post('/perintah/{command}/ubah', [Hq\CommandController::class, 'revise'])->name('commands.revise');
        Route::post('/perintah/{command}/tolak', [Hq\CommandController::class, 'reject'])->name('commands.reject');

        Route::get('/papan', [Hq\BoardController::class, 'index'])->name('board');

        Route::get('/tugas/{task}', [Hq\TaskController::class, 'show'])->name('tasks.show');
        Route::get('/tugas/{task}/live', [Hq\TaskController::class, 'live'])->name('tasks.live');
        Route::post('/tugas/{task}/hentikan', [Hq\TaskController::class, 'stop'])->name('tasks.stop');
        Route::post('/tugas/{task}/ulangi', [Hq\TaskController::class, 'retry'])->name('tasks.retry');

        Route::get('/laporan', [Hq\ReportController::class, 'index'])->name('reports');
        Route::get('/agent/{agent?}', [Hq\AgentController::class, 'index'])->name('agents');

        Route::get('/pengaturan', [Hq\SettingsController::class, 'index'])->name('settings');
        Route::post('/pengaturan/notifikasi/{kind}', [Hq\SettingsController::class, 'toggle'])->name('settings.notify');
        Route::post('/pengaturan/telegram/pasangkan', [Hq\SettingsController::class, 'pair'])->name('settings.pair');
        Route::post('/pengaturan/telegram/putuskan', [Hq\SettingsController::class, 'unlink'])->name('settings.unlink');
        Route::post('/pengaturan/token', [Hq\SettingsController::class, 'createToken'])->name('settings.tokens.store');
        Route::delete('/pengaturan/token/{token}', [Hq\SettingsController::class, 'revokeToken'])->name('settings.tokens.destroy');
        Route::post('/pengaturan/akun', [Hq\SettingsController::class, 'account'])->name('settings.account');
    });
});

/*
|--------------------------------------------------------------------------
| Publik — romeverse.space (kantor 3D, hanya dilihat)
|--------------------------------------------------------------------------
*/
Route::get('/', [OfficeController::class, 'show'])->name('office');
Route::post('/telegram/webhook', TelegramWebhookController::class)->name('telegram.webhook');
