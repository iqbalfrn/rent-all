<?php

use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\ListingController;
use App\Http\Controllers\Owner\ProfileController;
use App\Http\Controllers\Owner\RentalRecordController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'owner'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function (): void {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');

        Route::get('listings', [ListingController::class, 'index'])->name('listings.index');
        Route::get('listings/create', [ListingController::class, 'create'])->name('listings.create');
        Route::post('listings', [ListingController::class, 'store'])->name('listings.store');
        Route::get('listings/{listing}', [ListingController::class, 'show'])->name('listings.show');
        Route::get('listings/{listing}/edit', [ListingController::class, 'edit'])->name('listings.edit');
        Route::put('listings/{listing}', [ListingController::class, 'update'])->name('listings.update');
        Route::patch('listings/{listing}/availability', [ListingController::class, 'updateAvailability'])->name('listings.availability');
        Route::patch('listings/{listing}/archive', [ListingController::class, 'archive'])->name('listings.archive');
        Route::delete('listings/{listing}', [ListingController::class, 'destroy'])->name('listings.destroy');

        Route::get('rentals', [RentalRecordController::class, 'index'])->name('rentals.index');
        Route::get('rentals/create', [RentalRecordController::class, 'create'])->name('rentals.create');
        Route::post('rentals', [RentalRecordController::class, 'store'])->name('rentals.store');
        Route::get('rentals/{rentalRecord}', [RentalRecordController::class, 'show'])->name('rentals.show');
        Route::get('rentals/{rentalRecord}/edit', [RentalRecordController::class, 'edit'])->name('rentals.edit');
        Route::put('rentals/{rentalRecord}', [RentalRecordController::class, 'update'])->name('rentals.update');
        Route::patch('rentals/{rentalRecord}/status', [RentalRecordController::class, 'updateStatus'])->name('rentals.status');
        Route::delete('rentals/{rentalRecord}', [RentalRecordController::class, 'destroy'])->name('rentals.destroy');
    });
