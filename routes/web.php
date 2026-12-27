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
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AdReportController;
use App\Http\Controllers\AdvertisementController;
use App\Http\Controllers\PublicAdvertisementController;
use App\Http\Controllers\StaffInvitationController;


// Customer website: admins are sent to the admin panel
Route::middleware('customer')->group(function () {
    Route::get('/', [PublicAdvertisementController::class, 'index'])->name('welcome');
    Route::get('/search', [PublicAdvertisementController::class, 'search'])->name('public.search');
    Route::get('/view-ad/{id}', [PublicAdvertisementController::class, 'show'])->name('public.ad.show');
});

// Link in the staff invitation email (the controller checks the signature)
Route::get('/staff/invitation/{user}/{hash}', [StaffInvitationController::class, 'show'])->name('staff.invitation');
Route::post('/staff/invitation/{user}/{hash}', [StaffInvitationController::class, 'store'])->middleware('throttle:10,1');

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

// Staff pages: "can:open-..." checks the page access set on the Staff page
Route::middleware(['auth', 'admin'])->group(function () {

    Route::middleware('can:open-moderation')->group(function () {
        Route::get('/admin/moderation', [ModerationController::class, 'index'])->name('admin.moderation.index');
        Route::post('/admin/ads/{ad}/approve', [ModerationController::class, 'approve'])->name('admin.ads.approve');
        Route::post('/admin/ads/{ad}/reject', [ModerationController::class, 'reject'])->name('admin.ads.reject');
    });

    Route::middleware('can:open-reports')->group(function () {
        Route::get('/admin/reports', [ReportController::class, 'index'])->name('admin.reports.index');
        Route::post('/admin/reports/{ad}/dismiss', [ReportController::class, 'dismiss'])->name('admin.reports.dismiss');
    });

    Route::get('/admin/moderation/{ad}', [ModerationController::class, 'show'])->middleware('can:review-ads')->name('admin.moderation.show');
    Route::post('/admin/ads/{ad}/take-down', [ModerationController::class, 'takeDown'])->middleware('can:take-down-ads')->name('admin.ads.take-down');
    Route::get('/admin/history', [ModerationController::class, 'history'])->middleware('can:open-history')->name('admin.history.index');
    Route::get('/admin/ads', [AdController::class, 'index'])->middleware('can:open-ads')->name('admin.ads.index');

    Route::resource('categories', CategoryController::class)->except('show')->middleware('can:open-categories');
    Route::resource('locations', LocationController::class)->except('show')->middleware('can:open-locations');
});

// Admins only
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', DashboardController::class)->name('admin.dashboard');

    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::patch('/admin/users/{user}/status', [UserController::class, 'updateStatus'])->name('admin.users.status');

    Route::resource('admin/staff', StaffController::class)->except('show')->parameters(['staff' => 'user'])->names('admin.staff');
    Route::post('/admin/staff/{user}/invitation', [StaffController::class, 'resendInvitation'])->middleware('throttle:6,1')->name('admin.staff.invite');
});

require __DIR__.'/auth.php';
