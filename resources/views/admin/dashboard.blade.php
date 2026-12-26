@php
    $tiles = [
        ['Pending ads', $adsByStatus['pending'] ?? 0, route('admin.moderation.index'), 'Waiting for review', 'check'],
        ['Reported ads', $reportedCount, route('admin.reports.index'), 'With open reports', 'flag'],
        ['Active ads', $adsByStatus['active'] ?? 0, route('admin.ads.index', ['status' => 'active']), 'Live on the website', 'external'],
        ['Rejected ads', $adsByStatus['rejected'] ?? 0, route('admin.ads.index', ['status' => 'rejected']), 'Rejected or taken down', 'x'],
        ['Total ads', $adsByStatus->sum(), route('admin.ads.index'), 'In every status', 'ads'],
        ['Total users', $userCount, route('admin.users.index'), $suspendedCount.' suspended', 'users'],
    ];
    $largest = max(1, $categories->max('advertisements_count') ?? 0);
@endphp

<x-admin-layout title="Dashboard" subtitle="Welcome back, {{ auth()->user()->name }}">
    <div class="reveal-group grid grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
        @foreach ($tiles as [$label, $value, $url, $hint, $icon])
            <a href="{{ $url }}" class="flex items-start justify-between gap-2 bg-white p-5 rounded-2xl border border-slate-200 hover:border-indigo-300 hover:shadow-md transition-all">
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-slate-600">{{ $label }}</span>
                    <span class="block text-3xl font-extrabold text-slate-800 my-1">{{ number_format($value) }}</span>
                    <span class="block text-xs text-slate-500">{{ $hint }}</span>
                </span>
                <span class="hidden sm:block bg-indigo-50 text-indigo-600 p-2.5 rounded-xl"><x-admin.icon :name="$icon" class="w-5 h-5" /></span>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
        <x-admin.card class="p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-slate-800">Next to review</h2>
                <a href="{{ route('admin.moderation.index') }}" class="text-sm font-semibold text-indigo-600 hover:underline">See all</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($pendingAds as $ad)
                    <li class="flex items-center justify-between gap-3 py-3">
                        <x-admin.ad-summary :ad="$ad" />
                        <span class="hidden sm:block text-xs text-slate-500 whitespace-nowrap">{{ $ad->updated_at->diffForHumans() }}</span>
                    </li>
                @empty
                    <li class="py-6 text-sm text-slate-500">Nothing to review. All clear!</li>
                @endforelse
            </ul>
        </x-admin.card>

        <x-admin.card class="p-6">
            <h2 class="font-bold text-slate-800 mb-4">Ads per category</h2>
            <ul>
                @forelse ($categories as $category)
                    <li>
                        <a href="{{ route('admin.ads.index', ['category' => $category->id]) }}" title="{{ $category->name }}: {{ $category->advertisements_count }} {{ Str::plural('ad', $category->advertisements_count) }}"
                            class="grid grid-cols-[6.5rem_1fr_2.5rem] items-center gap-3 text-sm py-2 px-2 -mx-2 rounded-xl hover:bg-slate-50 transition-colors">
                            <span class="truncate text-slate-600">{{ $category->name }}</span>
                            <span class="h-3"><span class="block h-full rounded-r bg-indigo-600" style="width: {{ $category->advertisements_count / $largest * 100 }}%"></span></span>
                            <span class="text-right font-bold text-slate-800 tabular-nums">{{ number_format($category->advertisements_count) }}</span>
                        </a>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">No categories yet.</li>
                @endforelse
            </ul>
        </x-admin.card>
    </div>

    <h2 class="font-bold text-slate-800 mt-8 mb-3">Moderator activity</h2>
    <x-admin.table :headings="['Reviewer', 'Reviewed', 'Approved', 'Rejected', 'Taken down', 'Last review']" :rows="$moderators" empty="No moderators yet.">
        @foreach ($moderators as $moderator)
            <tr class="tabular-nums">
                <td class="px-6 py-4 whitespace-nowrap">
                    <a href="{{ route('admin.history.index', ['moderator' => $moderator->id]) }}" class="font-bold text-slate-800 hover:text-indigo-600">{{ $moderator->name }}</a>
                    <span class="block text-xs text-slate-500">{{ $moderator->role->name }}</span>
                </td>
                <td class="px-6 py-4 font-bold text-slate-800">{{ $moderator->moderations_count }}</td>
                <td class="px-6 py-4">{{ $moderator->approved_count }}</td>
                <td class="px-6 py-4">{{ $moderator->rejected_count }}</td>
                <td class="px-6 py-4">{{ $moderator->taken_down_count }}</td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $moderator->moderations_max_created_at?->diffForHumans() ?? 'Never' }}</td>
            </tr>
        @endforeach
    </x-admin.table>
</x-admin-layout>
