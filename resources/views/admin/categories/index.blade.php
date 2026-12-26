<x-admin-layout title="Categories" subtitle="{{ $categories->count() }} {{ Str::plural('category', $categories->count()) }}">
    <x-slot name="actions">
        <x-admin.button-link :href="route('categories.create')">Add category</x-admin.button-link>
    </x-slot>

    <x-admin.table :headings="['Name', 'Belongs to', 'Ads', 'Action']" :rows="$categories" empty="No categories yet.">
        @foreach ($categories as $category)
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="px-6 py-4 font-bold text-slate-800">{{ $category->name }}</td>
                <td class="px-6 py-4">{{ $category->parent?->name ?? 'Main category' }}</td>
                <td class="px-6 py-4 tabular-nums">{{ $category->advertisements_count }}</td>
                <td class="px-6 py-4"><x-admin.item-actions route="categories" :item="$category" /></td>
            </tr>
        @endforeach
    </x-admin.table>
</x-admin-layout>
