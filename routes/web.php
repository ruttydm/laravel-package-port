<?php

use App\Http\Controllers\CapabilityController;
use App\Http\Controllers\PortStatusController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortStatusController::class, 'index'])->name('ports.index');
Route::get('/packages.json', [PortStatusController::class, 'json'])->name('ports.json');
Route::get('/capabilities', [CapabilityController::class, 'index'])->name('capabilities.index');
Route::get('/capabilities/{slug}', [CapabilityController::class, 'show'])->name('capabilities.show');
