<x-guest-layout>
    <div class="w-screen max-w-[480px] px-4 py-8">
        <div class="bg-white rounded-3xl border border-slate-100 p-8 sm:p-12 shadow-2xl">
            <div class="flex items-center justify-center gap-2 mb-8">
                <span class="bg-indigo-600 p-2 rounded-xl text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                </span>
                <span class="text-xl font-extrabold text-slate-900">Quick<span class="text-indigo-600">Sell</span></span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 text-center">This link does not work</h1>
            <p class="text-sm text-slate-500 text-center mt-2 mb-8">It has expired or was already used. If you have a password, log in. If not, ask your admin to send a new invitation.</p>
            <a href="{{ route('login') }}" class="block w-full text-center bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm py-3.5 rounded-xl transition-colors">Go to log in</a>
        </div>
    </div>
</x-guest-layout>
