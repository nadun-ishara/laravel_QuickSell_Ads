{{-- Success / error messages: slide in, leave after 4 seconds (paused while hovered) --}}
@if (session('success') || session('error'))
    <div class="fixed top-20 inset-x-4 sm:left-auto sm:right-6 sm:w-96 z-50 space-y-3">
        @foreach (['success', 'error'] as $type)
            @if (session($type))
                <div x-data="{ show: true, timer: null, start() { this.timer = setTimeout(() => this.show = false, 4000) } }"
                    x-init="start()" x-show="show" @mouseenter="clearTimeout(timer)" @mouseleave="start()"
                    x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100 translate-x-0"
                    x-transition:leave-end="opacity-0 translate-x-8" role="{{ $type === 'error' ? 'alert' : 'status' }}"
                    class="animate-slide-in flex items-center gap-3 p-4 rounded-2xl border shadow-xl text-sm font-bold {{ $type === 'error' ? 'bg-red-50 border-red-100 text-red-600' : 'bg-emerald-50 border-emerald-100 text-emerald-700' }}">
                    <span class="flex-1">{{ session($type) }}</span>
                    <button type="button" @click="show = false" aria-label="Close message"
                        class="text-lg leading-none opacity-60 hover:opacity-100 transition-opacity">&times;</button>
                </div>
            @endif
        @endforeach
    </div>
@endif
