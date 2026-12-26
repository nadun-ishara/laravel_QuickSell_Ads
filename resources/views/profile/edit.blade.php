{{-- Admins stay inside the admin panel, everyone else sees the website layout --}}
@php($isAdmin = auth()->user()->isAdmin())
<x-dynamic-component :component="$isAdmin ? 'admin-layout' : 'app-layout'" title="Profile" subtitle="Your account details">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="{{ $isAdmin ? '' : 'py-12' }}">
        <div class="{{ $isAdmin ? 'max-w-3xl' : 'max-w-7xl mx-auto sm:px-6 lg:px-8' }} space-y-6">

                <div>
                    @include('profile.partials.update-profile-information-form')
                </div>


                <div>
                    @include('profile.partials.update-password-form')
                </div>


                <div>
                    @include('profile.partials.delete-user-form')
                </div>
        </div>
    </div>
</x-dynamic-component>
@unless ($isAdmin)
    <x-footer/>
@endunless
