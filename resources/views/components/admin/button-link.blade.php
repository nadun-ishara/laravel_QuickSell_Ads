{{-- Main action in the page header --}}
<a {{ $attributes->merge(['class' => 'shrink-0 bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2.5 rounded-xl text-sm font-bold transition-colors']) }}>{{ $slot }}</a>
