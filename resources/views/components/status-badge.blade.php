@props(['status'])

@php
    [$label, $classes, $dot] = match ($status) {
        'active' => ['Active', 'bg-emerald-50 text-emerald-700 border-emerald-100', 'bg-emerald-500'],
        'approved' => ['Approved', 'bg-emerald-50 text-emerald-700 border-emerald-100', 'bg-emerald-500'],
        'pending' => ['Pending', 'bg-amber-50 text-amber-700 border-amber-100', 'bg-amber-500'],
        'invited' => ['Invited', 'bg-amber-50 text-amber-700 border-amber-100', 'bg-amber-500'],
        'rejected' => ['Rejected', 'bg-rose-50 text-rose-700 border-rose-100', 'bg-rose-500'],
        'taken_down' => ['Taken down', 'bg-rose-50 text-rose-700 border-rose-100', 'bg-rose-500'],
        'suspended' => ['Suspended', 'bg-rose-50 text-rose-700 border-rose-100', 'bg-rose-500'],
        default => [ucfirst($status), 'bg-slate-50 text-slate-600 border-slate-200', 'bg-slate-400'],
    };
@endphp

<span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest border whitespace-nowrap {{ $classes }}">
    <span class="w-1.5 h-1.5 rounded-full mr-2 {{ $dot }}"></span>{{ $label }}
</span>
