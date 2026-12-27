@php
    $percent = fn (int $count) => $stats['total'] ? round($count / $stats['total'] * 100, 1) : 0;
    $tiles = [
        ['Active users', $stats['active'], 'Can log in and use the website'],
        ['Suspended users', $stats['suspended'], 'Blocked from logging in'],
        ['Users with ads', $stats['sellers'], 'Have posted at least one ad'],
    ];
@endphp

<x-admin-layout title="Users" subtitle="{{ $stats['total'] }} {{ Str::plural('user', $stats['total']) }} in total">
    <div class="reveal-group grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        @foreach ($tiles as [$label, $count, $hint])
            <div class="bg-white p-5 rounded-2xl border border-slate-200">
                <p class="text-sm font-semibold text-slate-600">{{ $label }}</p>
                <p class="my-1 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold text-slate-800">{{ $percent($count) }}%</span>
                    <span class="text-sm text-slate-500">{{ number_format($count) }} of {{ number_format($stats['total']) }}</span>
                </p>
                <div class="h-2 rounded-full bg-indigo-100 overflow-hidden my-3" aria-hidden="true">
                    <div class="h-full rounded-full bg-indigo-600" style="width: {{ $percent($count) }}%"></div>
                </div>
                <p class="text-xs text-slate-500">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    <x-admin.card class="p-6 mb-6">
        <h2 class="font-bold text-slate-800 mb-4">Users by role</h2>
        <ul class="space-y-3">
            @foreach ($roles as $role)
                @php($count = $stats['roles'][$role->id] ?? 0)
                <li class="grid grid-cols-[5.5rem_1fr_6rem] items-center gap-3 text-sm" title="{{ $role->name }}: {{ $count }} of {{ $stats['total'] }}">
                    <span class="text-slate-600">{{ $role->name }}</span>
                    <span class="h-3"><span class="block h-full rounded-r bg-indigo-600" style="width: {{ $percent($count) }}%"></span></span>
                    <span class="text-right tabular-nums"><span class="font-bold text-slate-800">{{ $percent($count) }}%</span> <span class="text-slate-500">({{ number_format($count) }})</span></span>
                </li>
            @endforeach
        </ul>
    </x-admin.card>

    <x-admin.filters placeholder="Search by name or email">
        <x-admin.select name="role" label="All roles" :options="$roles->pluck('name', 'id')" />
        <x-admin.select name="status" label="All statuses" :options="['active' => 'Active', 'suspended' => 'Suspended']" />
    </x-admin.filters>

    <x-admin.table :headings="['User', 'Role', 'Ads', 'Joined', 'Status']" :rows="$users" empty="No users match your search.">
        @foreach ($users as $user)
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                        <x-admin.avatar :name="$user->name" />
                        <div>
                            <span class="block font-bold text-slate-800">{{ $user->name }}</span>
                            <span class="block text-xs text-slate-500">{{ $user->email }}</span>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4">{{ $user->role->name }}</td>
                <td class="px-6 py-4 tabular-nums">
                    @if ($user->advertisements_count)
                        <a href="{{ route('admin.ads.index', ['q' => $user->email]) }}" class="font-semibold text-indigo-600 hover:underline">{{ $user->advertisements_count }}</a>
                    @else
                        0
                    @endif
                </td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $user->created_at?->format('M d, Y') ?? '–' }}</td>
                <td class="px-6 py-4"><x-status-badge :status="$user->status" /></td>
            </tr>
        @endforeach
    </x-admin.table>
</x-admin-layout>
