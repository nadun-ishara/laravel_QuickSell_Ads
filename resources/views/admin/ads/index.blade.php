<x-admin-layout title="All ads" subtitle="{{ $ads->total() }} {{ Str::plural('ad', $ads->total()) }} found">
    <x-admin.filters placeholder="Search by ad title or seller">
        <x-admin.select name="status" label="All statuses" :options="['active' => 'Active', 'pending' => 'Pending', 'rejected' => 'Rejected']" />
        <x-admin.select name="category" label="All categories" :options="$categories->pluck('name', 'id')" />
    </x-admin.filters>

    <x-admin.table :headings="['Advertisement', 'Category', 'Price', 'Status', 'Posted', 'Action']" :rows="$ads" empty="No ads match your search.">
        @foreach ($ads as $ad)
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="px-6 py-4"><x-admin.ad-summary :ad="$ad" /></td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $ad->category->name }}<span class="block text-xs text-slate-500">{{ $ad->location->name }}</span></td>
                <td class="px-6 py-4 whitespace-nowrap font-bold text-slate-800">LKR {{ number_format($ad->price) }}</td>
                <td class="px-6 py-4"><x-status-badge :status="$ad->status" /></td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $ad->created_at->format('M d, Y') }}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <a href="{{ route('admin.moderation.show', $ad) }}" class="text-xs font-bold text-indigo-600 hover:underline">
                        {{ $ad->status === 'active' ? 'View / take down' : 'View' }}
                    </a>
                </td>
            </tr>
        @endforeach
    </x-admin.table>
</x-admin-layout>
