@props(['headings', 'rows', 'empty'])

<x-admin.card>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-sm text-slate-600">
            <thead>
                <tr class="bg-slate-50/50">
                    @foreach ($headings as $heading)
                        <th scope="col" class="px-6 py-4 text-left text-[10px] font-black text-slate-500 uppercase tracking-widest whitespace-nowrap">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @if ($rows->isEmpty())
                    <tr>
                        <td colspan="{{ count($headings) }}" class="px-6 py-20 text-center text-slate-500 font-bold">{{ $empty }}</td>
                    </tr>
                @else
                    {{ $slot }}
                @endif
            </tbody>
        </table>
    </div>
</x-admin.card>

@if ($rows instanceof \Illuminate\Contracts\Pagination\Paginator)
    <div class="mt-6">{{ $rows->links() }}</div>
@endif
