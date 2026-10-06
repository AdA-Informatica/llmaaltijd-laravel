<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use App\Http\Controllers\ProductBarcodeController;
use Illuminate\Support\Facades\Route;

Route::apiResource('health', HealthController::class)
    ->only(['index'])
    ->names('health');

Route::get('products/barcode/{barcode}', ProductBarcodeController::class)
    ->where('barcode', '[0-9]+')
    ->name('products.barcode');
