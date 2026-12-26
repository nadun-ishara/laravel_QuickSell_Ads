<x-admin-layout title="Locations" subtitle="{{ $locations->count() }} {{ Str::plural('location', $locations->count()) }}">
    <x-slot name="actions">
        <x-admin.button-link :href="route('locations.create')">Add location</x-admin.button-link>
    </x-slot>

    <x-admin.table :headings="['Name', 'Belongs to', 'Ads', 'Action']" :rows="$locations" empty="No locations yet.">
        @foreach ($locations as $location)
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="px-6 py-4 font-bold text-slate-800">{{ $location->name }}</td>
                <td class="px-6 py-4">{{ $location->parent?->name ?? 'Main location' }}</td>
                <td class="px-6 py-4 tabular-nums">{{ $location->advertisements_count }}</td>
                <td class="px-6 py-4"><x-admin.item-actions route="locations" :item="$location" /></td>
            </tr>
        @endforeach
    </x-admin.table>
</x-admin-layout>
