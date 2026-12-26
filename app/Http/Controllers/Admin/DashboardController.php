<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdReport;
use App\Models\Advertisement;
use App\Models\Category;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $adsByStatus = Advertisement::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $categories = Category::withCount('advertisements')->orderByDesc('advertisements_count')->orderBy('name')->get();

        // Current staff, plus anyone who reviewed ads before their role changed
        $moderators = User::with('role')
            ->where(fn ($query) => $query
                ->whereHas('role', fn ($role) => $role->whereIn('slug', ['admin', 'moderator']))
                ->orWhereHas('moderations'))
            ->withCount([
                'moderations',
                'moderations as approved_count' => fn ($query) => $query->where('action', 'approved'),
                'moderations as rejected_count' => fn ($query) => $query->where('action', 'rejected'),
                'moderations as taken_down_count' => fn ($query) => $query->where('action', 'taken_down'),
            ])
            ->withMax('moderations', 'created_at')
            ->withCasts(['moderations_max_created_at' => 'datetime'])
            ->orderByDesc('moderations_count')
            ->orderBy('name')
            ->get();

        return view('admin.dashboard', [
            'userCount' => User::count(),
            'suspendedCount' => User::where('status', 'suspended')->count(),
            'adsByStatus' => $adsByStatus,
            'reportedCount' => AdReport::open()->distinct()->count('advertisement_id'),
            'pendingAds' => Advertisement::with(['images', 'user'])->where('status', 'pending')->oldest('updated_at')->take(5)->get(),
            'categories' => $categories,
            'moderators' => $moderators,
        ]);
    }
}
