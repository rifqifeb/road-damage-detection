<?php

use App\Http\Controllers\RoadDetectionController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Public detection routes (usable by guests AND logged-in users)
Route::get('/',        [RoadDetectionController::class, 'showUpload'])->name('upload');
Route::post('/detect', [RoadDetectionController::class, 'detect'])->name('detect');

// Protected dashboard and admin routes
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [RoadDetectionController::class, 'dashboard'])->name('dashboard');

    // Admin report management
    Route::get('/admin/reports',                              [AdminController::class, 'index'])->name('admin.reports');
    Route::patch('/admin/reports/{report}/status',            [AdminController::class, 'updateStatus'])->name('admin.updateStatus');
});

// Breeze user profile routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Breeze auth routes (login, register, logout, etc.)
require __DIR__.'/auth.php';
