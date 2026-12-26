@props(['name', 'label', 'options'])

{{-- $options is [value => text] --}}
<select name="{{ $name }}" aria-label="{{ $label }}"
    class="border-slate-200 rounded-2xl text-sm pl-4 pr-10 py-3 focus:ring-2 focus:ring-indigo-600 focus:border-transparent">
    <option value="">{{ $label }}</option>
    @foreach ($options as $value => $text)
        <option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $text }}</option>
    @endforeach
</select>
