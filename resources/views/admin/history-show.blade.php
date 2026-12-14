@extends('admin.layout')
@section('title', 'Compare versions')
@section('heading', 'Compare versions')

@section('actions')<a class="btn btn-outline btn-sm" href="{{ route('admin.history.index') }}">Back to History</a>@endsection

@section('content')
@php
    $canRestore = ! auth('admin')->user()->isEditor();
    $why = $r->unavailable();
    $fields = $why && $r->target === null ? [] : $r->fields();
    $hidden = $r->hiddenFields();
@endphp
<p class="mb-1 font-bold">{{ $log->summary }}</p>
<p class="mb-4 text-sm text-ink-soft">{{ $log->created_at?->format('d M Y, H:i') }} by {{ $log->user_name ?: 'Unknown' }}</p>

<div class="mb-4 flex flex-wrap gap-2">
    @if($log->snapshot_before !== null)<a class="btn btn-sm {{ $r->version === 'before' ? 'btn-primary' : 'btn-outline' }}" href="{{ route('admin.history.show', [$log, 'version' => 'before']) }}">Version before this change</a>@endif
    @if($log->snapshot_after !== null)<a class="btn btn-sm {{ $r->version === 'after' ? 'btn-primary' : 'btn-outline' }}" href="{{ route('admin.history.show', [$log, 'version' => 'after']) }}">Version saved by this change</a>@endif
</div>

@if($why)<p class="mb-4 rounded-lg border border-brand-red bg-red-50 p-3 font-bold text-brand-red-dark">{{ $why }}</p>@endif
@if($r->rebuilds() && ! $why)<p class="mb-4 rounded-lg border border-yellow-600 bg-yellow-50 p-3">This item no longer exists. Restoring creates it again.</p>@endif
@if($hidden)<p class="mb-4 text-sm text-ink-soft">{{ implode(', ', array_map(fn ($f) => str_replace('_', ' ', $f), $hidden)) }}: changed (value hidden). Hidden values are never stored, so they cannot be restored.</p>@endif

<form method="POST" action="{{ route('admin.history.confirm', $log) }}">
    @csrf
    <input type="hidden" name="version" value="{{ $r->version }}">
    <div class="overflow-x-auto rounded-xl bg-white shadow"><table class="w-full text-sm">
        <thead class="bg-gray-50 text-left"><tr>
            @if($canRestore && ! $why)<th class="w-10 p-3"><span class="sr-only">Restore</span></th>@endif
            <th class="w-40 p-3">Field</th><th class="p-3">Now</th><th class="p-3">{{ $r->version === 'before' ? 'Before this change' : 'Saved by this change' }}</th>
        </tr></thead>
        <tbody>@forelse($fields as $f)
            <tr class="border-t align-top">
                @if($canRestore && ! $why)<td class="p-3"><input type="checkbox" name="fields[]" value="{{ $f }}" id="f-{{ $f }}" class="size-4 accent-brand-red" checked @disabled($r->rebuilds())></td>@endif
                <th class="p-3 text-left font-bold"><label for="f-{{ $f }}">{{ ucfirst(str_replace('_', ' ', $f)) }}</label></th>
                <td class="p-3"><div class="max-h-64 overflow-y-auto whitespace-pre-wrap break-words rounded bg-red-50 p-2">{{ $r->show($f, $r->current[$f] ?? null) }}</div></td>
                <td class="p-3"><div class="max-h-64 overflow-y-auto whitespace-pre-wrap break-words rounded bg-green-50 p-2">{{ $r->show($f, $r->target[$f] ?? null) }}</div></td>
            </tr>
        @empty<tr><td colspan="4" class="p-6 text-ink-soft">The item already matches this version.</td></tr>@endforelse</tbody>
    </table></div>
    @if($canRestore && ! $why && ($fields || $r->item?->deleted_at))
        <button class="btn btn-primary mt-4">Restore this version</button>
        <p class="mt-2 text-sm text-ink-soft">Untick any field you want to keep as it is now. You confirm on the next screen.</p>
    @endif
</form>
@endsection
