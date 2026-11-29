<?php

use App\Http\Controllers\OfficeController;
use Illuminate\Support\Facades\Route;

// Halaman kantor & panel "Simpan & pindahkan" hanya untuk admin (login browser).
// Buat akun admin: php artisan office:admin
Route::middleware('auth.basic')->group(function () {
    Route::get('/', [OfficeController::class, 'show'])->name('office');
    Route::patch('/office/agents/{agent}', [OfficeController::class, 'updateAgent'])->name('office.agents.update');
});
