@props(['route', 'item'])

{{-- Edit and delete for a category or location row --}}
<div class="flex items-center gap-4 text-xs font-bold shrink-0">
    <a href="{{ route($route.'.edit', $item) }}" class="text-indigo-600 hover:underline">Edit</a>
    @if ($item->advertisements_count || $item->children_count)
        <span class="text-slate-400 cursor-not-allowed" title="Can't be deleted while it has ads or sub-items">Delete</span>
    @else
        <form method="POST" action="{{ route($route.'.destroy', $item) }}" onsubmit="return confirm('Delete this item?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-rose-600 hover:underline">Delete</button>
        </form>
    @endif
</div>
