<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\ModelController;
use App\Http\Controllers\ItemController;

Route::get('/', function () {
    return redirect()->route('brands.index');
});

// Brand routes
Route::resource('brands', BrandController::class);
Route::post('brands/check-duplicate', [BrandController::class, 'checkDuplicate'])->name('brands.checkDuplicate');

// Model routes
Route::resource('models', ModelController::class);
Route::post('models/check-duplicate', [ModelController::class, 'checkDuplicate'])->name('models.checkDuplicate');
Route::get('models/by-brand/{brandId}', [ModelController::class, 'getByBrand'])->name('models.byBrand');

// Item routes
Route::resource('items', ItemController::class);
Route::post('items/check-duplicate', [ItemController::class, 'checkDuplicate'])->name('items.checkDuplicate');
