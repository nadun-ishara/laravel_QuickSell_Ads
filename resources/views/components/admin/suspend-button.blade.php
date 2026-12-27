@props(['user'])

{{-- Suspend or reactivate an account --}}
@php($suspended = $user->isSuspended())
<form method="POST" action="{{ route('admin.users.status', $user) }}"
    @if (! $suspended) onsubmit="return confirm('Suspend this user? They will be signed out and unable to log in.')" @endif>
    @csrf
    @method('PATCH')
    <input type="hidden" name="status" value="{{ $suspended ? 'active' : 'suspended' }}">
    <button type="submit" class="text-xs font-bold hover:underline {{ $suspended ? 'text-emerald-700' : 'text-rose-600' }}">{{ $suspended ? 'Reactivate' : 'Suspend' }}<span class="sr-only"> {{ $user->name }}</span></button>
</form>
