<?php

use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\PortStatusController;
use App\Mcp\Servers\CatalogServer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [DirectoryController::class, 'index'])->name('directory.index');
Route::get('/ports', [PortStatusController::class, 'index'])->name('ports.index');
Route::get('/packages.json', [PortStatusController::class, 'json'])->name('ports.json');
Route::get('/directory', fn (Request $request) => redirect()->route('directory.index', $request->query(), 301));
Route::get('/agents', fn () => view('agents', ['tools' => collect(CatalogServer::TOOLS)->map(fn (string $tool) => app($tool))]))->name('agents');

// The capability pages were folded into the directory.
Route::permanentRedirect('/capabilities', '/');
Route::get('/capabilities/{slug}', fn (Request $request, string $slug) => redirect()->route('directory.index', array_filter(['capability' => $slug, 'language' => $request->query('language')]), 301));
