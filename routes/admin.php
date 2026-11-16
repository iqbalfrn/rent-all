<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ListingController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\RentalRecordController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::patch('users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
        Route::patch('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');

        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('categories/{category}', [CategoryController::class, 'show'])->name('categories.show');
        Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::patch('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('categories/{category}/activate', [CategoryController::class, 'activate'])->name('categories.activate');
        Route::patch('categories/{category}/deactivate', [CategoryController::class, 'deactivate'])->name('categories.deactivate');

        Route::get('regions', [RegionController::class, 'index'])->name('regions.index');
        Route::get('regions/create', [RegionController::class, 'create'])->name('regions.create');
        Route::post('regions', [RegionController::class, 'store'])->name('regions.store');
        Route::get('regions/{region}', [RegionController::class, 'show'])->name('regions.show');
        Route::get('regions/{region}/edit', [RegionController::class, 'edit'])->name('regions.edit');
        Route::patch('regions/{region}', [RegionController::class, 'update'])->name('regions.update');
        Route::patch('regions/{region}/activate', [RegionController::class, 'activate'])->name('regions.activate');
        Route::patch('regions/{region}/deactivate', [RegionController::class, 'deactivate'])->name('regions.deactivate');

        Route::get('listings', [ListingController::class, 'index'])->name('listings.index');
        Route::get('listings/{listing}', [ListingController::class, 'show'])->name('listings.show');
        Route::patch('listings/{listing}/suspend', [ListingController::class, 'suspend'])->name('listings.suspend');
        Route::patch('listings/{listing}/restore', [ListingController::class, 'restore'])->name('listings.restore');
        Route::delete('listings/{listing}', [ListingController::class, 'destroy'])->name('listings.destroy');

        Route::get('rentals', [RentalRecordController::class, 'index'])->name('rentals.index');
        Route::get('rentals/{rentalRecord}', [RentalRecordController::class, 'show'])->name('rentals.show');
    });
