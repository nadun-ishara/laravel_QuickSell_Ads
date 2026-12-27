<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendAdStatusEmail;
use App\Models\AdModeration;
use App\Models\Advertisement;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ModerationController extends Controller
{
    /** Ads waiting for review, oldest first. */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'category' => 'nullable|integer',
        ]);

        $ads = Advertisement::with(['category', 'location', 'images', 'user'])
            ->where('status', 'pending')
            ->search($filters['q'] ?? null)
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->oldest('updated_at')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('admin.moderation.index', compact('ads', 'categories'));
    }

    /** Full ad preview with seller details, reports and history. */
    public function show(Advertisement $ad)
    {
        $ad->load(['category', 'location', 'images', 'openReports.user',
            'moderations' => fn ($query) => $query->with('moderator')->latest()->latest('id')]);
        $ad->load(['user' => fn ($query) => $query->withCount([
            'advertisements',
            'advertisements as rejected_ads_count' => fn ($query) => $query->where('status', 'rejected'),
        ])]);

        return view('admin.moderation.show', compact('ad'));
    }

    /** Every decision: who made it, when and why. */
    public function history(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'action' => ['nullable', Rule::in(array_keys(AdModeration::ACTIONS))],
            'moderator' => 'nullable|integer',
        ]);

        $moderations = AdModeration::with('moderator')
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->whereLike('ad_title', "%{$term}%"))
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['moderator'] ?? null, fn ($query, $id) => $query->where('moderator_id', $id))
            ->latest()->latest('id')
            ->paginate(20)
            ->withQueryString();

        $moderators = User::whereHas('moderations')->orderBy('name')->get();

        return view('admin.moderation.history', compact('moderations', 'moderators'));
    }

    public function approve(Request $request, Advertisement $ad)
    {
        if (! $this->decide($request->user(), $ad, 'pending', 'active', 'approved')) {
            return $this->alreadyHandled($ad);
        }

        SendAdStatusEmail::dispatch($ad, 'Approved',
            "Congratulations {$ad->user->name}! Your ad '{$ad->title}' is now Live.");

        return redirect()->route('admin.moderation.index')->with('success', 'The advertisement was approved and the seller will be notified.');
    }

    public function reject(Request $request, Advertisement $ad)
    {
        $decision = $this->validateReason($request);

        if (! $this->decide($request->user(), $ad, 'pending', 'rejected', 'rejected', $decision)) {
            return $this->alreadyHandled($ad);
        }

        SendAdStatusEmail::dispatch($ad, 'Rejected', $this->reasonEmail($ad, 'was not approved', $decision));

        return redirect()->route('admin.moderation.index')->with('success', 'The advertisement was rejected and the seller will be notified.');
    }

    /** Remove an ad that is already live. */
    public function takeDown(Request $request, Advertisement $ad)
    {
        $decision = $this->validateReason($request);

        if (! $this->decide($request->user(), $ad, 'active', 'rejected', 'taken_down', $decision)) {
            return $this->alreadyHandled($ad);
        }

        SendAdStatusEmail::dispatch($ad, 'Taken Down', $this->reasonEmail($ad, 'was taken down', $decision));

        return redirect()->route('admin.moderation.show', $ad)->with('success', 'The advertisement was taken down and the seller will be notified.');
    }

    /**
     * Change the ad's status and record the decision. Returns false when the ad
     * is no longer in the expected status, e.g. another moderator was faster.
     */
    private function decide(User $moderator, Advertisement $ad, string $from, string $to, string $action, array $decision = []): bool
    {
        Gate::authorize('moderate', $ad);

        return DB::transaction(function () use ($moderator, $ad, $from, $to, $action, $decision) {
            $locked = Advertisement::whereKey($ad->id)->where('status', $from)->lockForUpdate()->first();

            if (! $locked) {
                return false;
            }

            $locked->update(['status' => $to] + ($to === 'active' ? ['published_at' => now()] : []));
            $locked->moderations()->create([
                'moderator_id' => $moderator->id,
                'ad_title' => $locked->title,
                'action' => $action,
            ] + $decision);

            if ($to === 'rejected') {
                $locked->resolveReports($moderator);
            }

            return true;
        });
    }

    private function validateReason(Request $request): array
    {
        return $request->validate([
            'reason' => ['required', Rule::in(AdModeration::REASONS)],
            'note' => 'nullable|required_if:reason,Other|string|max:1000',
        ], [
            'reason.required' => 'Please choose a reason.',
            'note.required_if' => 'Please explain the reason when you choose "Other".',
        ]);
    }

    private function reasonEmail(Advertisement $ad, string $what, array $decision): string
    {
        $note = filled($decision['note'] ?? null) ? "\nDetails: {$decision['note']}" : '';

        return "Hi {$ad->user->name}, unfortunately your ad '{$ad->title}' {$what}.\n\n"
            ."Reason: {$decision['reason']}{$note}\n\n"
            .'You can edit the ad from your dashboard and it will be reviewed again.';
    }

    private function alreadyHandled(Advertisement $ad)
    {
        return redirect()->route('admin.moderation.show', $ad)->with('error', 'This advertisement has already been handled.');
    }
}
