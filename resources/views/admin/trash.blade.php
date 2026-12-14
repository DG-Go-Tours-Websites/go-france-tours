@extends('admin.layout')
@section('title', 'Trash')
@section('heading', 'Trash')

@section('content')
<p class="mb-4 max-w-3xl text-ink-soft">Deleted content is kept here for {{ \App\Support\Versioning\Trash::KEEP_DAYS }} days, then removed for good. Enquiries do not come here.</p>

<div class="overflow-x-auto rounded-xl bg-white shadow"><table class="w-full text-sm">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">Item</th><th class="p-3">Area</th><th class="p-3 whitespace-nowrap">Deleted</th><th class="p-3 whitespace-nowrap">Removed for good on</th><th class="p-3">Actions</th></tr></thead>
    <tbody>@forelse($items as $i)
        <tr class="border-t align-top">
            <td class="p-3 font-bold">{{ \Illuminate\Support\Str::limit($i['label'], 90) }}</td>
            <td class="p-3 whitespace-nowrap">{{ $i['area'] }}</td>
            <td class="p-3 whitespace-nowrap">{{ $i['deleted_at']->format('d M Y') }}</td>
            <td class="p-3 whitespace-nowrap">{{ $i['purge_at']->format('d M Y') }}</td>
            <td class="p-3">
                <form method="POST" action="{{ route('admin.trash.restore', [$i['type'], $i['id']]) }}" class="inline">@csrf<button class="btn btn-primary btn-sm">Restore</button></form>
                <details class="mt-2">
                    <summary class="cursor-pointer font-bold text-brand-red underline">Delete permanently</summary>
                    <form method="POST" action="{{ route('admin.trash.destroy', [$i['type'], $i['id']]) }}" class="mt-2 flex flex-wrap items-end gap-2">
                        @csrf @method('DELETE')
                        <label class="text-sm font-bold">Your password <input type="password" name="password" class="field-input mt-1" required autocomplete="current-password"></label>
                        <button class="btn btn-outline-red btn-sm">Delete for good</button>
                    </form>
                </details>
            </td>
        </tr>
    @empty<tr><td colspan="5" class="p-6 text-ink-soft">The Trash is empty.</td></tr>@endforelse</tbody>
</table></div>
@endsection
