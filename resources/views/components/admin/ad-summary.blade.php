@props(['ad'])

{{-- Small photo, title and seller, used in the admin tables --}}
<div class="flex items-center gap-4">
    <div class="w-12 h-12 bg-slate-100 rounded-2xl overflow-hidden shrink-0 border border-slate-200">
        @if ($ad->images->isNotEmpty())
            <img src="{{ asset('storage/' . $ad->images->first()->file_path) }}" alt="" class="w-full h-full object-cover">
        @endif
    </div>
    <div class="min-w-0">
        <a href="{{ route('admin.moderation.show', $ad) }}" class="block max-w-[16rem] truncate font-bold text-slate-800 hover:text-indigo-600">{{ $ad->title }}</a>
        <span class="block text-xs text-slate-500">{{ $ad->user->name }} · {{ $ad->user->email }}</span>
    </div>
</div>

