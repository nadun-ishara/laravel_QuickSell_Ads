@php
    $member ??= null;
    $ownAccount = $member?->is(auth()->user());
    $account = ! $member && old('account') === 'existing' ? 'existing' : 'new';
    $role = old('role', $member?->role->slug ?? 'moderator');
    $permissions = $errors->any() ? (array) old('permissions', []) : ($member?->staff?->permissions ?? \App\Models\Staff::DEFAULT_PERMISSIONS);
    $roles = [
        'moderator' => ['Moderator', 'Opens only the pages you choose below'],
        'admin' => ['Admin', 'Opens everything, including users and staff'],
    ];
@endphp

<x-admin-layout :title="$member ? 'Edit staff' : 'Add staff'" :subtitle="$member->name ?? 'Invite someone to the admin panel'">
    <x-slot name="actions">
        <a href="{{ route('admin.staff.index') }}" class="shrink-0 text-sm font-semibold text-slate-500 hover:text-indigo-600">Back to staff</a>
    </x-slot>

    <form method="POST" action="{{ $member ? route('admin.staff.update', $member) : route('admin.staff.store') }}" x-data="{ role: @js($role), account: @js($account) }" class="max-w-3xl space-y-6">
        @csrf
        @if ($member)
            @method('PUT')
        @endif

        <x-admin.card class="p-6 sm:p-8">
            <h2 class="font-bold text-slate-800 mb-5">Personal details</h2>

            @unless ($member)
                <fieldset class="flex flex-wrap gap-x-6 gap-y-2 mb-5 text-sm font-semibold text-slate-700">
                    <legend class="sr-only">Account</legend>
                    @foreach (['new' => 'New person', 'existing' => 'Existing user'] as $value => $label)
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="account" value="{{ $value }}" x-model="account" @checked($account === $value) class="text-indigo-600 focus:ring-indigo-600">
                            {{ $label }}
                        </label>
                    @endforeach
                </fieldset>
                <p x-show="account === 'existing'" x-cloak class="text-sm text-slate-500 mb-5">Enter the email of a customer. They keep their name, password and ads.</p>
            @endunless

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div x-show="account === 'new'">
                    <x-admin.field name="name" label="Full name" :value="$member?->name" maxlength="255" required x-bind:disabled="account !== 'new'" />
                </div>
                <x-admin.field name="email" type="email" label="Email" :value="$member?->email" maxlength="255" required />
                @if ($member)
                    <x-admin.field name="job_title" label="Job title (optional)" :value="$member->staff?->job_title" maxlength="100" placeholder="e.g. Senior moderator" />
                    <x-admin.field name="phone" type="tel" label="Phone (optional)" :value="$member->staff?->phone" maxlength="20" placeholder="e.g. 077 123 4567" />
                @endif
            </div>

            @unless ($member)
                <p x-show="account === 'new'" class="text-sm text-slate-500 mt-5">We will email them a link to create their own password. It works for {{ \App\Models\User::INVITATION_DAYS }} days.</p>
            @endunless
        </x-admin.card>

        <x-admin.card class="p-6 sm:p-8">
            <h2 class="font-bold text-slate-800 mb-5">Role and access</h2>

            @if ($ownAccount)
                <p class="text-sm text-slate-500">You are an admin and can open everything. You can't change your own role.</p>
            @else
                <fieldset>
                    <legend class="sr-only">Role</legend>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($roles as $value => [$label, $text])
                            <label class="flex gap-3 p-4 rounded-xl border cursor-pointer transition-colors" :class="role === '{{ $value }}' ? 'border-indigo-600 bg-indigo-50' : 'border-slate-200 hover:border-slate-300'">
                                <input type="radio" name="role" value="{{ $value }}" x-model="role" @checked($role === $value) class="mt-0.5 text-indigo-600 focus:ring-indigo-600">
                                <span>
                                    <span class="block text-sm font-bold text-slate-800">{{ $label }}</span>
                                    <span class="block text-xs text-slate-500">{{ $text }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('role')" class="mt-1" />
                </fieldset>

                <fieldset x-show="role === 'moderator'" x-transition.opacity class="mt-6">
                    <legend class="text-sm font-semibold text-slate-700 mb-3">Pages this moderator can open</legend>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4">
                        @foreach (\App\Models\Staff::PAGES as $page => [$label, $text])
                            <label class="flex gap-3 cursor-pointer">
                                <input type="checkbox" name="permissions[]" value="{{ $page }}" @checked(in_array($page, $permissions, true)) class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-600">
                                <span>
                                    <span class="block text-sm font-semibold text-slate-800">{{ $label }}</span>
                                    <span class="block text-xs text-slate-500">{{ $text }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="[...$errors->get('permissions'), ...\Illuminate\Support\Arr::flatten($errors->get('permissions.*'))]" class="mt-2" />
                </fieldset>
            @endif
        </x-admin.card>

        <button type="submit" data-loading-text="{{ $member ? 'Saving...' : 'Sending...' }}"
            class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm px-6 py-3 rounded-xl transition-colors disabled:opacity-70">@if ($member) Save changes @else <span x-text="account === 'new' ? 'Send invitation' : 'Add to staff'">Send invitation</span> @endif</button>
    </form>
</x-admin-layout>
