<x-admin-layout :title="isset($location) ? 'Edit location' : 'Add location'" :subtitle="$location->name ?? 'Cities and areas where ads are posted'">
    <x-slot name="actions">
        <a href="{{ route('locations.index') }}" class="shrink-0 text-sm font-semibold text-slate-500 hover:text-indigo-600">Back to list</a>
    </x-slot>

    <x-admin.card class="max-w-2xl p-6 sm:p-8">
        <form action="{{ isset($location) ? route('locations.update', $location) : route('locations.store') }}" method="post" class="space-y-6">
            @csrf
            @isset($location)
                @method('PUT')
            @endisset

            <div>
                <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $location->name ?? '') }}" maxlength="255" placeholder="e.g. Colombo" required
                    class="w-full border-slate-300 rounded-xl px-4 py-3 text-sm text-slate-800 focus:ring-2 focus:ring-indigo-600 focus:border-transparent">
                <x-input-error :messages="[...$errors->get('name'), ...$errors->get('slug')]" class="mt-1" />
            </div>

            <div>
                <label for="parent_id" class="block text-sm font-semibold text-slate-700 mb-1.5">Belongs to (optional)</label>
                <select id="parent_id" name="parent_id"
                    class="w-full border-slate-300 rounded-xl px-4 py-3 text-sm text-slate-800 focus:ring-2 focus:ring-indigo-600 focus:border-transparent">
                    <option value="">Nothing, this is a main location</option>
                    @foreach ($locations as $parent)
                        <option value="{{ $parent->id }}" @selected(old('parent_id', $location->parent_id ?? null) == $parent->id)>{{ $parent->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('parent_id')" class="mt-1" />
            </div>

            <button type="submit" data-loading-text="Saving..."
                class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm px-6 py-3 rounded-xl transition-colors disabled:opacity-70">Save location</button>
        </form>
    </x-admin.card>
</x-admin-layout>
