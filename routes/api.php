<?php

use App\Http\Controllers\Api\CatalogController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.')->middleware('throttle:120,1')->controller(CatalogController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('packages', 'packages')->name('packages.index');
    Route::get('packages/{vendor}/{package}', 'package')->name('packages.show');
    Route::get('capabilities', 'capabilities')->name('capabilities.index');
    Route::get('capabilities/{slug}', 'capability')->name('capabilities.show');
    Route::get('libraries', 'libraries')->name('libraries.index');
    Route::get('libraries/{language}/{path}', 'library')->where('path', '.*')->name('libraries.show');
    Route::get('search', 'search')->name('search');
    Route::get('resolve', 'resolve')->name('resolve');
    Route::post('composer-plan', 'composerPlan')->name('composer-plan');
});
