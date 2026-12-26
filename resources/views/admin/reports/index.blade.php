<x-admin-layout title="Reported ads" subtitle="{{ $ads->total() }} {{ Str::plural('ad', $ads->total()) }} with open reports">
    <x-admin.filters placeholder="Search by ad title or seller">
        <x-admin.select name="reason" label="All reasons" :options="array_combine(\App\Models\AdReport::REASONS, \App\Models\AdReport::REASONS)" />
    </x-admin.filters>

    <x-admin.table :headings="['Advertisement', 'Status', 'Reports', 'Reasons', 'Action']" :rows="$ads" empty="No reported ads. All clear!">
        @foreach ($ads as $ad)
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="px-6 py-4"><x-admin.ad-summary :ad="$ad" /></td>
                <td class="px-6 py-4"><x-status-badge :status="$ad->status" /></td>
                <td class="px-6 py-4 font-bold text-slate-800">{{ $ad->open_reports_count }}</td>
                <td class="px-6 py-4 min-w-[12rem]">{{ $ad->openReports->pluck('reason')->unique()->join(', ') }}</td>
                <td class="px-6 py-4">
                    <a href="{{ route('admin.moderation.show', $ad) }}"
                        class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-colors">Review</a>
                </td>
            </tr>
        @endforeach
    </x-admin.table>
</x-admin-layout>
