@props(['name', 'label', 'value' => null, 'hint' => null])

{{-- Label, text input, hint and error --}}
<div>
    <label for="{{ $name }}" class="block text-sm font-semibold text-slate-700 mb-1.5">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $value) }}"
        {{ $attributes->merge(['type' => 'text', 'class' => 'w-full border-slate-300 rounded-xl px-4 py-3 text-sm text-slate-800 focus:ring-2 focus:ring-indigo-600 focus:border-transparent']) }}>
    @if ($hint)
        <p class="text-xs text-slate-500 mt-1">{{ $hint }}</p>
    @endif
    <x-input-error :messages="$errors->get($name)" class="mt-1" />
</div>
