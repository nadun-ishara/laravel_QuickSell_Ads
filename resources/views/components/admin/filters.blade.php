@props(['placeholder'])

{{-- Search box plus any extra <x-admin.select> filters --}}
<form method="GET" class="flex flex-col sm:flex-row sm:flex-wrap gap-3 mb-6">
    <input type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}"
        class="flex-1 min-w-[14rem] border-slate-200 rounded-2xl text-sm px-4 py-3 focus:ring-2 focus:ring-indigo-600 focus:border-transparent">
    {{ $slot }}
    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-widest transition-colors">Filter</button>
    @if (request()->query())
        <a href="{{ url()->current() }}" class="self-center text-xs font-bold text-slate-500 hover:text-indigo-600">Clear</a>
    @endif
</form>
