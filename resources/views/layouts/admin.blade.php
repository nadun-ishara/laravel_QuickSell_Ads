<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} - QuickSell Admin</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-100 text-slate-600">
        <div x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false">
            @include('layouts.admin-sidebar')

            {{-- dark background behind the sidebar on small screens --}}
            <div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar = false" class="fixed inset-0 z-30 bg-slate-900/60 lg:hidden"></div>

            <div class="min-h-screen lg:pl-64">
                <header class="sticky top-0 z-20 bg-white border-b border-slate-200">
                    <div class="flex items-center gap-3 px-4 sm:px-8 min-h-[4.5rem] py-3">
                        <button type="button" @click="sidebar = true" :aria-expanded="sidebar" aria-controls="admin-sidebar" aria-label="Open menu"
                            class="lg:hidden -ml-2 p-2 rounded-xl text-slate-500 hover:bg-slate-100">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                        </button>
                        <div class="flex-1 min-w-0">
                            <h1 class="text-xl font-extrabold text-slate-800 tracking-tight truncate">{{ $title }}</h1>
                            @if ($subtitle)
                                <p class="text-xs text-slate-500 truncate">{{ $subtitle }}</p>
                            @endif
                        </div>
                        {{ $actions ?? '' }}
                    </div>
                </header>

                <x-flash-messages />

                <main class="p-4 sm:p-8 max-w-7xl">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
