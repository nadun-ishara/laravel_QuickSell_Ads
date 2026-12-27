<x-guest-layout>
    <div class="w-screen max-w-[480px] px-4 py-8">
        <div class="bg-white rounded-3xl border border-slate-100 p-8 sm:p-12 shadow-2xl">
            <div class="flex items-center justify-center gap-2 mb-8">
                <span class="bg-indigo-600 p-2 rounded-xl text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                </span>
                <span class="text-xl font-extrabold text-slate-900">Quick<span class="text-indigo-600">Sell</span></span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 text-center">Create your password</h1>
            <p class="text-sm text-slate-500 text-center mt-2 mb-8">Hello {{ $member->name }}. You are joining the staff as {{ $member->role->name }}.</p>

            {{-- Posts back to the same signed link --}}
            <form method="POST" action="{{ request()->fullUrl() }}" class="space-y-5">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email</label>
                    <input id="email" type="email" value="{{ $member->email }}" readonly autocomplete="username"
                        class="w-full border-slate-200 bg-slate-50 rounded-xl px-4 py-3 text-sm text-slate-600 focus:ring-2 focus:ring-indigo-600 focus:border-transparent">
                </div>
                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password</label>
                    <input id="password" type="password" name="password" required autofocus autocomplete="new-password"
                        class="w-full border-slate-300 rounded-xl px-4 py-3 text-sm text-slate-800 focus:ring-2 focus:ring-indigo-600 focus:border-transparent">
                    <p class="text-xs text-slate-500 mt-1">At least 8 characters.</p>
                    <x-input-error :messages="$errors->get('password')" class="mt-1" />
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1.5">Confirm password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                        class="w-full border-slate-300 rounded-xl px-4 py-3 text-sm text-slate-800 focus:ring-2 focus:ring-indigo-600 focus:border-transparent">
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm py-3.5 rounded-xl transition-colors">Create password</button>
            </form>
        </div>
    </div>
</x-guest-layout>
