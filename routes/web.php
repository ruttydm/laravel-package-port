<?php

use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\PortStatusController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortStatusController::class, 'index'])->name('ports.index');
Route::get('/packages.json', [PortStatusController::class, 'json'])->name('ports.json');
Route::get('/directory', [DirectoryController::class, 'index'])->name('directory.index');

// The capability pages were folded into the directory.
Route::permanentRedirect('/capabilities', '/directory');
Route::get('/capabilities/{slug}', fn (Request $request, string $slug) => redirect()->route('directory.index', array_filter(['capability' => $slug, 'language' => $request->query('language')]), 301));
