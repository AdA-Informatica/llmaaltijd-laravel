<?php

declare(strict_types=1);

use App\Http\Controllers\AccountController;
use App\Http\Controllers\authentication\LoginController;
use App\Http\Controllers\authentication\LogoutController;
use App\Http\Controllers\authentication\RegisterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MealController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ScannerController;
use App\Http\Controllers\WeekMenuController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::get('/', [HomeController::class, 'index'])->name('home.index');

    Route::resource('account', AccountController::class)
        ->only(['index'])
        ->names('account');

    Route::resource('scanner', ScannerController::class)
        ->only(['index'])
        ->names('scanner');

    Route::resource('products', ProductController::class)
        ->only(['index', 'show'])
        ->names('products')
        ->where(['product' => '[0-9]{8,14}']);

    Route::resource('meals/weeks', WeekMenuController::class)
        ->only(['create', 'store', 'edit', 'update'])
        ->names('meals.weeks');

    Route::resource('meals', MealController::class)
        ->names('meals');
});
