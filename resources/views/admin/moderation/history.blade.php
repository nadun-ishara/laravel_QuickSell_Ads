<x-admin-layout title="Moderation history" subtitle="Who decided what, and when">
    <x-admin.filters placeholder="Search by ad title">
        <x-admin.select name="action" label="All decisions" :options="\App\Models\AdModeration::ACTIONS" />
        <x-admin.select name="moderator" label="All reviewers" :options="$moderators->pluck('name', 'id')" />
    </x-admin.filters>

    <x-admin.table :headings="['Advertisement', 'Decision', 'Reason', 'Reviewed by', 'Date']" :rows="$moderations" empty="No decisions found.">
        @foreach ($moderations as $moderation)
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="px-6 py-4 font-bold text-slate-800">
                    @if ($moderation->advertisement_id)
                        <a href="{{ route('admin.moderation.show', $moderation->advertisement_id) }}" class="hover:text-indigo-600">{{ $moderation->ad_title }}</a>
                    @else
                        {{ $moderation->ad_title }} <span class="text-xs font-normal text-slate-500">(deleted)</span>
                    @endif
                </td>
                <td class="px-6 py-4"><x-status-badge :status="$moderation->action" /></td>
                <td class="px-6 py-4 min-w-[12rem]">{{ $moderation->reason ?? '–' }}@if ($moderation->note)<span class="block text-xs text-slate-500">{{ $moderation->note }}</span>@endif</td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $moderation->moderator?->name ?? 'Deleted account' }}</td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $moderation->created_at->format('M d, Y H:i') }}</td>
            </tr>
        @endforeach
    </x-admin.table>
</x-admin-layout>
