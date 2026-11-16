<?php

use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\PublicCatalogController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingPageController::class)->name('home');

Route::get('/equipment', [PublicCatalogController::class, 'index'])->name('catalog.index');
Route::get('/equipment/{listing}', [PublicCatalogController::class, 'show'])->name('catalog.show');
