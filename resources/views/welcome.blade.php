<x-app-layout>
    <div class="bg-gradient-to-r from-indigo-700 to-purple-800 py-20 px-4">
        <div class="reveal-group max-w-7xl mx-auto text-center">
            <h1 class="text-4xl md:text-6xl font-extrabold text-white mb-6 tracking-tight">
                Buy & Sell Everything <br><span class="text-indigo-200">Faster with QuickSell</span>
            </h1>
            <p class="text-indigo-100 text-lg mb-10 max-w-2xl mx-auto">
                Find Anything in Sri Lanka
            </p>

            <div class="max-w-3xl mx-auto">
                <form action="{{ route('public.search') }}" method="GET" class="relative">
                    <input type="text" name="query" value="{{ request('query') }}"
                        placeholder="What are you looking for ?"
                        class="w-full pl-6 pr-32 py-5 rounded-full border-none shadow-2xl focus:ring-4 focus:ring-indigo-300 text-lg">
                    <button type="submit" data-loading-text="Search"
                        class="absolute right-3 top-3 bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-3 rounded-full font-bold transition duration-200">
                        Search
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- browse by category --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="flex justify-between items-center mb-8">
            <div>
                <h2 class="text-lg font-black text-gray-900 tracking-tighter">
                    Browse by Category
                </h2>
                <p class="text-sm text-gray-500 font-medium"></p>
            </div>
        </div>

        <div class="reveal-group grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
            @foreach ($categories as $category)
                <x-category-card :category="$category" />
            @endforeach
        </div>
    </div>

    {{-- latest advertisement --}}
    <div class="max-w-7xl mx-auto py-12 px-4">
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-gray-800 mb-8 flex">Latest Advertisements</h2>
            <a href="{{ route('public.search') }}" class="text-indigo-600 font-bold text-sm hover:underline">See all Advertisements →</a>
        </div>
        <div class="reveal-group grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            @foreach ($ads as $ad)
                <a href="{{ route('public.ad.show', $ad->id) }}"
                    class="bg-white rounded-2xl shadow-sm hover:shadow-md hover:-translate-y-1 transition-all duration-300 overflow-hidden border border-gray-100 group block">

                    <div x-data="{ active: 0, count: {{ $ad->images->count() }} }" class="relative h-48 bg-gray-200">
                        @foreach ($ad->images as $index => $image)
                            <img x-show="active === {{ $index }}"
                                src="{{ asset('storage/' . $image->file_path) }}" class="w-full h-full object-cover">
                        @endforeach

                        <template x-if="count > 1">
                            <div class="absolute bottom-2 inset-x-0 flex justify-center space-x-1">
                                <template x-for="i in count" :key="i">
                                    <div :class="active === i - 1 ? 'bg-indigo-600 w-4' : 'bg-white w-2'"
                                        class="h-1.5 rounded-full transition-all"></div>
                                </template>
                            </div>
                        </template>

                        <template x-if="count > 1">
                            <div
                                class="absolute inset-0 flex items-center justify-between px-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                <button @click.prevent.stop="active = (active - 1 + count) % count"
                                    class="bg-white/80 p-1 rounded-full shadow-sm text-gray-800 hover:bg-white z-10">❮</button>
                                <button @click.prevent.stop="active = (active + 1) % count"
                                    class="bg-white/80 p-1 rounded-full shadow-sm text-gray-800 hover:bg-white z-10">❯</button>
                            </div>
                        </template>
                    </div>

                    <div class="p-4">
                        <span
                            class="text-[10px] font-bold text-indigo-500 uppercase tracking-widest">{{ $ad->category->name }}</span>
                        <h3 class="font-bold text-gray-900 mt-1 truncate">{{ $ad->title }}</h3>
                        <p class="text-sm text-gray-500 flex items-center mt-1">
                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z">
                                </path>
                            </svg>
                            {{ $ad->location->name }}
                        </p>
                        <div class="mt-4 flex justify-between items-center border-t pt-3">
                            <span class="text-indigo-600 font-black">LKR {{ number_format($ad->price) }}</span>
                            <span
                                class="text-xs font-bold bg-gray-100 px-3 py-1.5 rounded-lg group-hover:bg-indigo-600 group-hover:text-white transition">View</span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    {{-- logincard --}}
    <div class="reveal-group max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="relative overflow-hidden rounded-[2.5rem] bg-indigo-600 shadow-2xl mb-10">

        <div class="absolute top-0 right-0 -mt-20 -mr-20 w-80 h-80 bg-white/10 rounded-full blur-3xl"></div>
        <div class="absolute bottom-0 left-0 -mb-20 -ml-20 w-64 h-64 bg-indigo-400/20 rounded-full blur-2xl"></div>


        <div class=" bg-gradient-to-r from-indigo-700 to-purple-800 relative px-8 py-12 md:px-20 md:py-16 flex flex-col lg:flex-row items-center justify-between gap-10">

            <div class="text-center lg:text-left">
                <h2 class="text-4xl md:text-5xl font-black text-white leading-[1.1] mb-6 tracking-tighter">
                    Sell Your Items <br>
                    <span class="text-white opacity-80">Faster Than Ever.</span>
                </h2>
                <p class="text-indigo-100/80 text-lg font-medium max-w-md mx-auto lg:mx-0">
                    Join Sri Lanka's fastest growing marketplace. Post your ad and get noticed by thousands of buyers instantly!
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-4 w-full lg:w-auto">
                <a href="{{ route('advertisements.create') }}"
                   class="group relative w-full sm:w-auto px-10 py-5 bg-white text-indigo-600 font-black rounded-3xl transition duration-300 transform hover:scale-105 shadow-xl flex items-center justify-center space-x-2">
                   <span class="text-lg">Post Your Ad Now</span>
                   <svg class="w-5 h-5 group-hover:translate-x-1 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                   </svg>
                </a>
            </div>

        </div>
    </div>
</div>
    </div>
    <x-footer />
</x-app-layout>
