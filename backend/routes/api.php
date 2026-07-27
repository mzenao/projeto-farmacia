<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::apiResources([
    'categories' => CategoryController::class,
    'suppliers' => SupplierController::class,
    'products' => ProductController::class,
]);

Route::apiResource('stock-movements', StockMovementController::class)
    ->only(['index', 'store', 'show']);

Route::apiResource('sales', SaleController::class)
    ->only(['index', 'store', 'show']);

Route::post('documents/validate', [DocumentController::class, 'validateDocument'])
    ->name('documents.validate');
