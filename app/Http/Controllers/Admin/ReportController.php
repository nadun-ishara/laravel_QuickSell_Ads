<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Models\AdReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    /** Ads with open reports, most reported first. */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'reason' => ['nullable', Rule::in(AdReport::REASONS)],
        ]);

        $ads = Advertisement::with(['images', 'user', 'openReports'])
            ->withCount('openReports')
            ->whereHas('openReports', fn ($query) => $query
                ->when($filters['reason'] ?? null, fn ($query, $reason) => $query->where('reason', $reason)))
            ->search($filters['q'] ?? null)
            ->orderByDesc('open_reports_count')
            ->oldest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reports.index', compact('ads'));
    }

    /** Close the reports and leave the ad as it is. */
    public function dismiss(Request $request, Advertisement $ad)
    {
        Gate::authorize('moderate', $ad);

        $ad->resolveReports($request->user());

        return redirect()->route('admin.reports.index')->with('success', 'The reports were dismissed.');
    }
}
