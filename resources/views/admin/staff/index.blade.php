<x-admin-layout title="Staff" subtitle="{{ $members->total() }} {{ Str::plural('person', $members->total()) }} with access to the admin panel">
    <x-slot name="actions">
        <x-admin.button-link :href="route('admin.staff.create')">Add staff</x-admin.button-link>
    </x-slot>

    <x-admin.filters placeholder="Search by name or email">
        <x-admin.select name="role" label="All roles" :options="['admin' => 'Admin', 'moderator' => 'Moderator']" />
        <x-admin.select name="status" label="All statuses" :options="['active' => 'Active', 'suspended' => 'Suspended']" />
    </x-admin.filters>

    <x-admin.table :headings="['Staff member', 'Role', 'Pages they can open', 'Status', 'Action']" :rows="$members" empty="No staff match your search.">
        @foreach ($members as $member)
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                        <x-admin.avatar :name="$member->name" />
                        <div>
                            <span class="block font-bold text-slate-800">{{ $member->name }}</span>
                            <span class="block text-xs text-slate-500">{{ $member->email }}</span>
                            @if ($member->staff?->phone)
                                <span class="block text-xs text-slate-500">{{ $member->staff->phone }}</span>
                            @endif
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="font-semibold text-slate-700">{{ $member->role->name }}</span>
                    <span class="block text-xs text-slate-500">{{ $member->staff?->job_title }}</span>
                </td>
                <td class="px-6 py-4 min-w-[15rem]">
                    @if ($member->isAdmin())
                        <span class="text-slate-500">Everything</span>
                    @else
                        <div class="flex flex-wrap gap-1.5">
                            @foreach (\App\Models\Staff::PAGES as $page => [$label])
                                @if ($member->canOpen($page))
                                    <span class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 text-xs font-medium whitespace-nowrap">{{ $label }}</span>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </td>
                <td class="px-6 py-4">
                    @if ($member->isInvited() && ! $member->isSuspended())
                        <x-status-badge status="invited" />
                        <form method="POST" action="{{ route('admin.staff.invite', $member) }}" class="mt-2">
                            @csrf
                            <button type="submit" class="text-xs font-bold text-indigo-600 hover:underline whitespace-nowrap">Resend invitation<span class="sr-only"> to {{ $member->name }}</span></button>
                        </form>
                    @else
                        <x-status-badge :status="$member->status" />
                    @endif
                </td>
                <td class="px-6 py-4">
                    <div class="flex items-center gap-4 text-xs font-bold whitespace-nowrap">
                        <a href="{{ route('admin.staff.edit', $member) }}" class="text-indigo-600 hover:underline">Edit</a>
                        @if ($member->is(auth()->user()))
                            <span class="font-normal text-slate-500">Your account</span>
                        @else
                            <x-admin.suspend-button :user="$member" />
                            <form method="POST" action="{{ route('admin.staff.destroy', $member) }}"
                                onsubmit="return confirm('Remove this person from the staff? They keep their account as a normal user.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline">Remove</button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-admin.table>
</x-admin-layout>
