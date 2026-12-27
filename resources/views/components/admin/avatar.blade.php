@props(['name'])

<span aria-hidden="true" class="w-10 h-10 shrink-0 rounded-full bg-indigo-50 text-indigo-700 font-bold flex items-center justify-center">{{ Str::upper(Str::substr($name, 0, 1)) }}</span>
