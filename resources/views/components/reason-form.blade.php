@props(['action', 'button', 'loading', 'reasons', 'textName' => 'note', 'textLabel' => 'Details'])

{{-- A required reason with optional details: reject, take down and report --}}
<form method="POST" action="{{ $action }}" class="space-y-3" x-data="{ reason: @js(old('reason', '')) }">
    @csrf
    <div>
        <label for="reason" class="block text-xs font-bold text-slate-500 mb-1">Reason</label>
        <select id="reason" name="reason" x-model="reason" required
            class="w-full border-slate-200 rounded-2xl text-sm px-4 py-3 focus:ring-2 focus:ring-indigo-600 focus:border-transparent">
            <option value="">Choose a reason</option>
            @foreach ($reasons as $reason)
                <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ $reason }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('reason')" class="mt-1" />
    </div>
    <div>
        <label for="{{ $textName }}" class="block text-xs font-bold text-slate-500 mb-1">
            {{ $textLabel }} <span x-text="reason === 'Other' ? '(required)' : '(optional)'"></span>
        </label>
        <textarea id="{{ $textName }}" name="{{ $textName }}" rows="3" maxlength="1000" :required="reason === 'Other'"
            class="w-full border-slate-200 rounded-2xl text-sm px-4 py-3 focus:ring-2 focus:ring-indigo-600 focus:border-transparent">{{ old($textName) }}</textarea>
        <x-input-error :messages="$errors->get($textName)" class="mt-1" />
    </div>
    <button type="submit" data-loading-text="{{ $loading }}"
        class="w-full bg-rose-600 hover:bg-rose-700 text-white py-3 rounded-2xl text-xs font-black uppercase tracking-widest transition-colors disabled:opacity-70">{{ $button }}</button>
</form>
