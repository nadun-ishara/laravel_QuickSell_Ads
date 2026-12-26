<x-admin-layout title="Users" subtitle="{{ $users->total() }} {{ Str::plural('user', $users->total()) }} found">
    <x-admin.filters placeholder="Search by name or email">
        <x-admin.select name="role" label="All roles" :options="$roles->pluck('name', 'id')" />
        <x-admin.select name="status" label="All statuses" :options="['active' => 'Active', 'suspended' => 'Suspended']" />
    </x-admin.filters>

    <x-admin.table :headings="['User', 'Ads', 'Joined', 'Status', 'Role', 'Action']" :rows="$users" empty="No users match your search.">
        @foreach ($users as $user)
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="px-6 py-4">
                    <span class="block font-bold text-slate-800">{{ $user->name }}</span>
                    <span class="text-xs text-slate-500">{{ $user->email }}</span>
                </td>
                <td class="px-6 py-4">{{ $user->advertisements_count }}</td>
                <td class="px-6 py-4 whitespace-nowrap">{{ $user->created_at?->format('M d, Y') ?? '–' }}</td>
                <td class="px-6 py-4"><x-status-badge :status="$user->status" /></td>
                @if ($user->is(auth()->user()))
                    <td class="px-6 py-4">{{ $user->role->name }}</td>
                    <td class="px-6 py-4 text-xs text-slate-500">Your account</td>
                @else
                    <td class="px-6 py-4">
                        <form method="POST" action="{{ route('admin.users.role', $user) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="role_id" aria-label="Role of {{ $user->name }}" class="border-slate-200 rounded-xl text-xs py-2 pl-3 pr-8">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" @selected($role->id === $user->role_id)>{{ $role->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="text-xs font-bold text-indigo-600 hover:underline">Save</button>
                        </form>
                    </td>
                    <td class="px-6 py-4">
                        @php($suspended = $user->isSuspended())
                        <form method="POST" action="{{ route('admin.users.status', $user) }}"
                            @if (! $suspended) onsubmit="return confirm('Suspend this user? They will be signed out and unable to log in.')" @endif>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $suspended ? 'active' : 'suspended' }}">
                            <button type="submit" class="text-xs font-bold hover:underline {{ $suspended ? 'text-emerald-700' : 'text-rose-600' }}">{{ $suspended ? 'Reactivate' : 'Suspend' }}</button>
                        </form>
                    </td>
                @endif
            </tr>
        @endforeach
    </x-admin.table>
</x-admin-layout>
