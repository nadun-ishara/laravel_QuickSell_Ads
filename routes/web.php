<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\AdController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AdReportController;
use App\Http\Controllers\AdvertisementController;
use App\Http\Controllers\PublicAdvertisementController;


// Customer website: admins are sent to the admin panel
Route::middleware('customer')->group(function () {
    Route::get('/', [PublicAdvertisementController::class, 'index'])->name('welcome');
    Route::get('/search', [PublicAdvertisementController::class, 'search'])->name('public.search');
    Route::get('/view-ad/{id}', [PublicAdvertisementController::class, 'show'])->name('public.ad.show');
});

Route::get('/auth/google', [GoogleController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleController::class, 'callback']);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified', 'customer'])->group(function(){
    Route::get('/dashboard', [AdvertisementController::class, 'index'])->name('dashboard');
    Route::get('ads/{id}/edit', [AdvertisementController::class, 'edit'])->name('advertisements.edit');
    Route::patch('ads/{id}', [AdvertisementController::class, 'update'])->name('advertisements.update');
    Route::delete('ads/{id}', [AdvertisementController::class, 'destroy'])->name('advertisements.destroy');

    Route::get('/ads/create', [AdvertisementController::class, 'create'])->name('advertisements.create');
    Route::post('/ads/store', [AdvertisementController::class, 'store'])->name('advertisements.store');
    Route::get('/ads/{id}', [AdvertisementController::class, 'show'])->name('advertisements.show');
    Route::post('/ads/{ad}/report', [AdReportController::class, 'store'])->middleware('throttle:10,1')->name('advertisements.report');

});

Route::middleware(['auth', 'admin'])->group(function () {

    Route::get('/admin/moderation', [ModerationController::class, 'index'])->name('admin.moderation.index');
    Route::get('/admin/moderation/{ad}', [ModerationController::class, 'show'])->name('admin.moderation.show');
    Route::get('/admin/history', [ModerationController::class, 'history'])->name('admin.history.index');
    Route::post('/admin/ads/{ad}/approve', [ModerationController::class, 'approve'])->name('admin.ads.approve');
    Route::post('/admin/ads/{ad}/reject', [ModerationController::class, 'reject'])->name('admin.ads.reject');
    Route::post('/admin/ads/{ad}/take-down', [ModerationController::class, 'takeDown'])->name('admin.ads.take-down');

    Route::get('/admin/reports', [ReportController::class, 'index'])->name('admin.reports.index');
    Route::post('/admin/reports/{ad}/dismiss', [ReportController::class, 'dismiss'])->name('admin.reports.dismiss');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', DashboardController::class)->name('admin.dashboard');
    Route::get('/admin/ads', [AdController::class, 'index'])->name('admin.ads.index');

    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::patch('/admin/users/{user}/role', [UserController::class, 'updateRole'])->name('admin.users.role');
    Route::patch('/admin/users/{user}/status', [UserController::class, 'updateStatus'])->name('admin.users.status');

    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('locations', LocationController::class)->except('show');
});

require __DIR__.'/auth.php';
