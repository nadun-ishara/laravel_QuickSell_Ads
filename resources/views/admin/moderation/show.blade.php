<x-admin-layout title="Review ad" subtitle="Ad #{{ $ad->id }}: {{ $ad->title }}">
    <x-slot name="actions">
        @can('open-moderation')
            <a href="{{ route('admin.moderation.index') }}" class="shrink-0 text-sm font-semibold text-slate-500 hover:text-indigo-600">Back to pending</a>
        @endcan
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 space-y-6">
            <x-admin.card>
                {{-- all photos --}}
                @if ($ad->images->isNotEmpty())
                    <div x-data="{ active: 0 }" class="p-4">
                        <div class="h-72 sm:h-96 bg-slate-100 rounded-3xl overflow-hidden">
                            @foreach ($ad->images as $image)
                                <img x-show="active === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif
                                    src="{{ asset('storage/' . $image->file_path) }}" alt="Photo {{ $loop->iteration }} of {{ $ad->title }}" class="w-full h-full object-contain">
                            @endforeach
                        </div>
                        @if ($ad->images->count() > 1)
                            <div class="flex gap-3 mt-3">
                                @foreach ($ad->images as $image)
                                    <button type="button" @click="active = {{ $loop->index }}" aria-label="Show photo {{ $loop->iteration }}"
                                        :class="active === {{ $loop->index }} ? 'border-indigo-600' : 'border-transparent'"
                                        class="w-16 h-16 rounded-2xl overflow-hidden border-2 transition-colors">
                                        <img src="{{ asset('storage/' . $image->file_path) }}" alt="" class="w-full h-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @else
                    <p class="p-10 text-center text-sm font-bold text-slate-500">This ad has no photos.</p>
                @endif

                <div class="p-6 sm:p-8 pt-2 sm:pt-2 space-y-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-2xl font-bold text-slate-800 tracking-tight">{{ $ad->title }}</h3>
                            <p class="text-indigo-600 font-black text-lg">LKR {{ number_format($ad->price, 2) }}</p>
                        </div>
                        <x-status-badge :status="$ad->status" />
                    </div>

                    <dl class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
                        @foreach (['Category' => $ad->category->name, 'Location' => $ad->location->name, 'Negotiable' => $ad->is_negotiable ? 'Yes' : 'No', 'Phone' => $ad->phone ?? 'Not added', 'Posted' => $ad->created_at->format('M d, Y')] as $label => $value)
                            <div>
                                <dt class="text-xs text-slate-500">{{ $label }}</dt>
                                <dd class="font-bold text-slate-700">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div>
                        <h4 class="text-xs text-slate-500 mb-1">Description</h4>
                        <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line break-words">{{ $ad->description }}</p>
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card class="p-6 sm:p-8">
                <h3 class="font-bold text-slate-800 mb-4">Moderation history</h3>
                <ul class="space-y-4">
                    @forelse ($ad->moderations as $moderation)
                        <li class="flex flex-wrap items-start gap-3 text-sm">
                            <x-status-badge :status="$moderation->action" />
                            <div class="flex-1 min-w-[12rem]">
                                <p class="text-slate-600"><span class="font-bold text-slate-800">{{ $moderation->moderator?->name ?? 'Deleted account' }}</span> · {{ $moderation->created_at->format('M d, Y H:i') }}</p>
                                @if ($moderation->reason)
                                    <p class="text-slate-500">{{ $moderation->reason }}@if ($moderation->note): {{ $moderation->note }}@endif</p>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">No decisions have been made on this ad yet.</li>
                    @endforelse
                </ul>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card class="p-6">
                <h3 class="font-bold text-slate-800 mb-4">Decision</h3>
                @if ($ad->user_id === auth()->id())
                    <p class="text-sm text-slate-500">This is your own ad, so another moderator or admin must review it.</p>
                @elseif ($ad->status === 'pending' && auth()->user()->can('open-moderation'))
                    <form method="POST" action="{{ route('admin.ads.approve', $ad) }}">
                        @csrf
                        <button type="submit" data-loading-text="Approving..."
                            class="w-full bg-emerald-600 hover:bg-emerald-700 text-white py-3 rounded-2xl text-xs font-black uppercase tracking-widest transition-colors disabled:opacity-70">Approve</button>
                    </form>
                    <hr class="my-5 border-slate-100">
                    <x-reason-form :action="route('admin.ads.reject', $ad)" button="Reject" loading="Rejecting..." :reasons="\App\Models\AdModeration::REASONS" text-label="Details for the seller" />
                @elseif ($ad->status === 'active' && auth()->user()->can('take-down-ads'))
                    <p class="text-sm text-slate-500 mb-4">This ad is live. Taking it down hides it and emails the seller.</p>
                    <x-reason-form :action="route('admin.ads.take-down', $ad)" button="Take down" loading="Taking down..." :reasons="\App\Models\AdModeration::REASONS" text-label="Details for the seller" />
                @elseif ($ad->status !== 'rejected')
                    <p class="text-sm text-slate-500">You can view this ad, but you don't have access to make this decision.</p>
                @else
                    <p class="text-sm text-slate-500">This ad is not live. It comes back for review if the seller edits it.</p>
                @endif
            </x-admin.card>

            @if ($ad->openReports->isNotEmpty() && auth()->user()->can('open-reports'))
                <x-admin.card class="p-6">
                    <h3 class="font-bold text-slate-800 mb-4">Open reports ({{ $ad->openReports->count() }})</h3>
                    <ul class="space-y-4 text-sm">
                        @foreach ($ad->openReports as $report)
                            <li>
                                <p class="font-bold text-slate-700">{{ $report->reason }}</p>
                                @if ($report->details)
                                    <p class="text-slate-500 break-words">{{ $report->details }}</p>
                                @endif
                                <p class="text-xs text-slate-500">{{ $report->user->name }} · {{ $report->created_at->diffForHumans() }}</p>
                            </li>
                        @endforeach
                    </ul>
                    @if ($ad->user_id !== auth()->id())
                        <form method="POST" action="{{ route('admin.reports.dismiss', $ad) }}" class="mt-5">
                            @csrf
                            <button type="submit" class="w-full border border-slate-200 hover:border-indigo-300 hover:text-indigo-600 text-slate-600 py-3 rounded-2xl text-xs font-black uppercase tracking-widest transition-colors">Dismiss reports</button>
                        </form>
                    @endif
                </x-admin.card>
            @endif

            <x-admin.card class="p-6 text-sm">
                <h3 class="font-bold text-slate-800 mb-4">Seller</h3>
                <p class="font-bold text-slate-700">{{ $ad->user->name }}</p>
                <p class="text-slate-500 break-words">{{ $ad->user->email }}</p>
                <p class="text-slate-500 mt-3">Joined {{ $ad->user->created_at?->format('M d, Y') ?? 'unknown' }}</p>
                <p class="text-slate-500">{{ $ad->user->advertisements_count }} {{ Str::plural('ad', $ad->user->advertisements_count) }}, {{ $ad->user->rejected_ads_count }} currently rejected</p>
                @if ($ad->user->isSuspended())
                    <div class="mt-3"><x-status-badge status="suspended" /></div>
                @endif
                @if (auth()->user()->isAdmin() && ! $ad->user->is(auth()->user()))
                    <div class="mt-4 pt-4 border-t border-slate-100"><x-admin.suspend-button :user="$ad->user" /></div>
                @endif
            </x-admin.card>
        </div>
    </div>
</x-admin-layout>
