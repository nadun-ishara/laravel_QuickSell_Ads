<?php

namespace App\Providers;

use App\Models\AdReport;
use App\Models\Advertisement;
use App\Policies\AdvertisementPolicy;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Counters shown in the admin sidebar
        View::composer('layouts.admin-sidebar', fn ($view) => $view->with([
            'pendingCount' => Advertisement::where('status', 'pending')->count(),
            'reportedCount' => AdReport::open()->distinct()->count('advertisement_id'),
        ]));
    }

    protected $policies = [
        Advertisement::class => AdvertisementPolicy::class,
    ];
}
