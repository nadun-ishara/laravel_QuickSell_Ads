@props(['route', 'active', 'icon', 'count' => 0])

@php($current = request()->routeIs($active))
<a href="{{ route($route) }}" @if ($current) aria-current="page" @endif
    class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ $current ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800 hover:text-white' }}">
    <x-admin.icon :name="$icon" class="w-5 h-5 shrink-0" />
    <span class="flex-1 min-w-0">{{ $slot }}</span>
    @if ($count)
        <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $current ? 'bg-white/20' : 'bg-amber-400 text-slate-900' }}">{{ $count }}</span>
    @endif
</a>
