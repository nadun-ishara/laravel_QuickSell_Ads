<?php

namespace App\Http\Controllers;

use App\Models\Advertisement;
use App\Models\AdReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AdReportController extends Controller
{
    /** One open report per user and ad: reporting again updates the first one. */
    public function store(Request $request, Advertisement $ad)
    {
        Gate::authorize('report', $ad);

        $data = $request->validate([
            'reason' => ['required', Rule::in(AdReport::REASONS)],
            'details' => 'nullable|required_if:reason,Other|string|max:1000',
        ], [
            'reason.required' => 'Please choose a reason.',
            'details.required_if' => 'Please explain the problem when you choose "Other".',
        ]);

        $ad->reports()->updateOrCreate(['user_id' => $request->user()->id, 'resolved_at' => null], $data);

        return back()->with('success', 'Thank you. Our moderators will check this ad.');
    }
}
