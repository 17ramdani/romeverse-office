<?php

use App\Http\Controllers\OfficeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [OfficeController::class, 'show'])->name('office');
Route::patch('/office/agents/{agent}', [OfficeController::class, 'updateAgent'])->name('office.agents.update');
