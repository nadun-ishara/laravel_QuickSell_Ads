{{-- Counters come from the view composer in AppServiceProvider --}}
<aside id="admin-sidebar" :class="sidebar && '!translate-x-0 !visible'"
    class="fixed inset-y-0 left-0 z-40 w-64 flex flex-col bg-slate-900 text-slate-300 transition-all duration-200 -translate-x-full invisible lg:translate-x-0 lg:visible">

    <div class="flex items-center justify-between px-5 h-[4.5rem] shrink-0">
        <a href="{{ route(auth()->user()->homeRoute()) }}" class="flex items-center gap-2.5">
            <span class="bg-indigo-600 p-1.5 rounded-lg">
                <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
            </span>
            <span class="text-lg font-extrabold text-white tracking-tight">QuickSell</span>
            <span class="text-[10px] font-bold text-indigo-300 bg-indigo-500/20 px-2 py-0.5 rounded-md">{{ auth()->user()->role->name }}</span>
        </a>
        <button type="button" @click="sidebar = false" aria-label="Close menu" class="lg:hidden p-1 text-slate-400 hover:text-white">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
    </div>

    {{-- each link is shown only to people who can open that page --}}
    <nav aria-label="Admin" class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
        @if (auth()->user()->isAdmin())
            <div class="space-y-1">
                <x-admin.sidebar-link route="admin.dashboard" active="admin.dashboard" icon="home">Dashboard</x-admin.sidebar-link>
            </div>
        @endif

        @if (auth()->user()->canOpenAny(['moderation', 'reports', 'history']))
            <div class="space-y-1">
                <p class="px-3 pb-1 text-xs font-semibold text-slate-400">Moderation</p>
                @can('open-moderation')
                    <x-admin.sidebar-link route="admin.moderation.index" active="admin.moderation.*" icon="check" :count="$pendingCount">Pending ads</x-admin.sidebar-link>
                @endcan
                @can('open-reports')
                    <x-admin.sidebar-link route="admin.reports.index" active="admin.reports.*" icon="flag" :count="$reportedCount">Reported ads</x-admin.sidebar-link>
                @endcan
                @can('open-history')
                    <x-admin.sidebar-link route="admin.history.index" active="admin.history.*" icon="clock">History</x-admin.sidebar-link>
                @endcan
            </div>
        @endif

        @if (auth()->user()->canOpenAny(['ads', 'categories', 'locations']))
            <div class="space-y-1">
                <p class="px-3 pb-1 text-xs font-semibold text-slate-400">Manage</p>
                @can('open-ads')
                    <x-admin.sidebar-link route="admin.ads.index" active="admin.ads.*" icon="ads">All ads</x-admin.sidebar-link>
                @endcan
                @can('open-categories')
                    <x-admin.sidebar-link route="categories.index" active="categories.*" icon="tag">Categories</x-admin.sidebar-link>
                @endcan
                @can('open-locations')
                    <x-admin.sidebar-link route="locations.index" active="locations.*" icon="pin">Locations</x-admin.sidebar-link>
                @endcan
            </div>
        @endif

        @if (auth()->user()->isAdmin())
            <div class="space-y-1">
                <p class="px-3 pb-1 text-xs font-semibold text-slate-400">People</p>
                <x-admin.sidebar-link route="admin.users.index" active="admin.users.*" icon="users">Users</x-admin.sidebar-link>
                <x-admin.sidebar-link route="admin.staff.index" active="admin.staff.*" icon="badge">Staff</x-admin.sidebar-link>
            </div>
        @endif
    </nav>

    <div class="border-t border-slate-800 p-3 space-y-1 shrink-0">
        {{-- moderators also use the website as customers, admins don't --}}
        @unless (auth()->user()->isAdmin())
            <x-admin.sidebar-link route="welcome" active="welcome" icon="external">View website</x-admin.sidebar-link>
        @endunless
        <x-admin.sidebar-link route="profile.edit" active="profile.*" icon="user">
            <span class="block truncate">{{ auth()->user()->name }}</span>
            <span class="block truncate text-xs font-normal opacity-70">{{ auth()->user()->email }}</span>
        </x-admin.sidebar-link>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium hover:bg-slate-800 hover:text-white transition-colors">
                <x-admin.icon name="logout" class="w-5 h-5 shrink-0" /> Log out
            </button>
        </form>
    </div>
</aside>
