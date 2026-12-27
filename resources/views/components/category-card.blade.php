@props(['category'])

@php
    // Colours and icon by category slug. Categories added later use the last one.
    [$box, $icon, $paths] = match ($category->slug) {
        'vehicles' => ['bg-blue-50', 'text-blue-600', ['M12 19l9 2-9-18-9 18 9-2zm0 0v-8']],
        'electronics' => ['bg-orange-50', 'text-orange-600', ['M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z']],
        'property' => ['bg-green-50', 'text-green-600', ['M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6']],
        'jobs' => ['bg-purple-50', 'text-purple-600', ['M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z']],
        'pets' => ['bg-red-50', 'text-red-600', ['M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z']],
        'services' => ['bg-indigo-50', 'text-indigo-600', ['M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z', 'M15 13a3 3 0 11-6 0 3 3 0 016 0z']],
        'other' => ['bg-pink-50', 'text-pink-600', ['M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3']],
        default => ['bg-slate-100', 'text-slate-600', ['M7 7h.01M7 3h5a1.99 1.99 0 011.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z']],
    };
@endphp

<a href="{{ route('public.search', ['category' => $category->id]) }}"
    class="group bg-white p-6 rounded-3xl border border-gray-100 shadow-sm hover:shadow-xl hover:border-indigo-100 transition duration-300 text-center">
    <div class="{{ $box }} w-12 h-12 rounded-2xl flex items-center justify-center mx-auto mb-4 group-hover:scale-110 transition duration-300">
        <svg class="w-6 h-6 {{ $icon }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            @foreach ($paths as $path)
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $path }}" />
            @endforeach
        </svg>
    </div>
    <span class="block font-bold text-gray-800 text-xs break-words">{{ $category->name }}</span>
    <span class="text-[10px] text-gray-500 font-medium">{{ number_format($category->active_ads_count) }} {{ Str::plural('ad', $category->active_ads_count) }}</span>
</a>
