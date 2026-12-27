<?php

namespace App\Providers;

use App\Models\AdReport;
use App\Models\Advertisement;
use App\Models\Staff;
use App\Models\User;
use App\Policies\AdvertisementPolicy;
use Illuminate\Support\Facades\Gate;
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
        // Page access: "open-moderation", "open-reports", ... used in routes and views
        foreach (array_keys(Staff::PAGES) as $page) {
            Gate::define("open-{$page}", fn (User $user) => $user->canOpen($page));
        }

        // These are reached from more than one page
        Gate::define('review-ads', fn (User $user) => $user->canOpenAny(['moderation', 'reports', 'history', 'ads']));
        Gate::define('take-down-ads', fn (User $user) => $user->canOpenAny(['moderation', 'reports', 'ads']));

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
