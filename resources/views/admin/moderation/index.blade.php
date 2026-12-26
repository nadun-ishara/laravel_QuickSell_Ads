<x-admin-layout title="Pending ads" subtitle="{{ $ads->total() }} {{ Str::plural('ad', $ads->total()) }} awaiting review">
    <x-admin.filters placeholder="Search by ad title or seller">
        <x-admin.select name="category" label="All categories" :options="$categories->pluck('name', 'id')" />
    </x-admin.filters>

    <x-admin.table :headings="['Advertisement', 'Category', 'Price', 'Submitted', 'Action']" :rows="$ads" empty="No advertisements are waiting for review.">
        @foreach ($ads as $ad)
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="px-6 py-4"><x-admin.ad-summary :ad="$ad" /></td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $ad->category->name }}<span class="block text-xs text-slate-500">{{ $ad->location->name }}</span></td>
                <td class="px-6 py-4 whitespace-nowrap font-bold text-slate-800">LKR {{ number_format($ad->price) }}</td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $ad->updated_at->diffForHumans() }}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    @if ($ad->user_id === auth()->id())
                        <span class="text-xs text-slate-500">Your ad: another reviewer must check it</span>
                    @else
                        <a href="{{ route('admin.moderation.show', $ad) }}"
                            class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition-colors">Review</a>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-admin.table>
</x-admin-layout>
