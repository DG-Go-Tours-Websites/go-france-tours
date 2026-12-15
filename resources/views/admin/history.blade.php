@extends('admin.layout')
@section('title', 'History')
@section('heading', 'History')

@section('content')
<p class="mb-4 text-ink-soft max-w-3xl">Everything done in the admin: who added, changed, deleted or restored something, and when. Open an entry to compare versions and restore one. Passwords, keys and tokens are never stored. Entries cannot be edited or removed.</p>

<form method="get" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow">
    <label class="text-sm font-bold">Who
        <select name="user" class="field-input mt-1"><option value="">Everyone</option>@foreach($users as $email => $name)<option value="{{ $email }}" @selected(request('user') === $email)>{{ $name ?: $email }}</option>@endforeach</select></label>
    <label class="text-sm font-bold">What
        <select name="action" class="field-input mt-1"><option value="">Any action</option>@foreach(\App\Models\ActivityLog::ACTIONS as $k => $v)<option value="{{ $k }}" @selected(request('action') === $k)>{{ $v }}</option>@endforeach</select></label>
    <label class="text-sm font-bold">Area
        <select name="area" class="field-input mt-1"><option value="">All areas</option>@foreach($areas as $a)<option value="{{ $a }}" @selected(request('area') === $a)>{{ $a }}</option>@endforeach</select></label>
    <label class="text-sm font-bold">From <input type="date" name="from" value="{{ request('from') }}" class="field-input mt-1"></label>
    <label class="text-sm font-bold">To <input type="date" name="to" value="{{ request('to') }}" class="field-input mt-1"></label>
    <label class="text-sm font-bold">Search <input type="search" name="q" value="{{ request('q') }}" class="field-input mt-1" placeholder="Name or title"></label>
    <button class="btn btn-primary btn-sm">Filter</button>
    @if(request()->query())<a class="btn btn-outline btn-sm" href="{{ route('admin.history.index') }}">Clear</a>@endif
</form>

@php
    $canRestore = ! auth('admin')->user()->isEditor();
    $pill = fn (string $a) => match ($a) {
        'created' => 'bg-blue-100 text-blue-800', 'updated' => 'bg-amber-100 text-amber-900', 'deleted', 'trashed', 'login_failed' => 'bg-red-100 text-red-800',
        'restored', 'login' => 'bg-green-100 text-green-800', default => 'bg-gray-100 text-gray-700',
    };
@endphp
<div class="overflow-x-auto rounded-xl bg-white shadow"><table class="w-full text-sm">
    <thead><tr class="border-b-2 text-left text-xs font-bold uppercase tracking-wide text-ink-soft">
        <th class="px-4 py-3 whitespace-nowrap">When (UTC)</th><th class="px-4 py-3">Who</th><th class="px-4 py-3">Action</th><th class="px-4 py-3">Item</th><th class="px-4 py-3">What changed</th></tr></thead>
    <tbody>@forelse($logs as $l)
        <tr class="border-t align-top">
            <td class="px-4 py-5 whitespace-nowrap">{{ $l->created_at?->copy()->utc()->format('d M Y, H:i') }}</td>
            <td class="px-4 py-5"><span class="font-semibold">{{ $l->user_name ?: ($l->user_email ?: 'Unknown') }}</span>@if($l->user_name && $l->user_email)<br><span class="text-ink-soft">{{ $l->user_email }}</span>@endif</td>
            <td class="px-4 py-5 whitespace-nowrap"><span class="inline-block rounded-full px-3 py-1 text-xs font-bold {{ $pill($l->action) }}">{{ $l->actionLabel() }}</span></td>
            <td class="px-4 py-5">
                @if($l->subject_type)<span class="text-ink-soft">{{ $l->subject_type }}</span><br><span class="font-bold">{{ $l->subject_label ?: '#'.$l->subject_id }}</span>
                @else<span class="font-bold">{{ $l->summary }}</span>@endif
                @if($l->ip)<span class="mt-1 block text-xs text-ink-soft">IP {{ $l->ip }}</span>@endif
            </td>
            <td class="px-4 py-4">
                @if($l->changes)
                    <details class="group">
                        <summary class="flex cursor-pointer list-none items-center gap-2 text-brand-link underline [&::-webkit-details-marker]:hidden">
                            <svg class="h-3 w-3 shrink-0 transition-transform group-open:rotate-90" viewBox="0 0 10 10" fill="currentColor" aria-hidden="true"><path d="M2 0l7 5-7 5z"/></svg>
                            {{ count($l->changes) }} {{ \Illuminate\Support\Str::plural('change', count($l->changes)) }}</summary>
                        <table class="mt-3 w-full min-w-[26rem] text-sm">
                            <thead><tr class="border-b-2 text-left text-xs font-bold uppercase tracking-wide text-ink-soft"><th class="py-2 pr-4">Field</th><th class="py-2 pr-4">Before</th><th class="py-2">After</th></tr></thead>
                            @foreach($l->changes as $field => [$old, $new])
                                <tr class="border-b align-top">
                                    <td class="py-2 pr-4 font-bold">{{ ucfirst(str_replace('_', ' ', $field)) }}</td>
                                    @if($old === '(hidden)')<td class="py-2 text-ink-soft" colspan="2">changed (value hidden)</td>
                                    @else
                                        <td class="max-w-[14rem] break-words py-2 pr-4 text-red-800">{{ $old === null || $old === '' ? '(empty)' : \Illuminate\Support\Str::limit((string) $old, 160) }}</td>
                                        <td class="max-w-[14rem] break-words py-2 text-green-800">{{ $new === null || $new === '' ? '(empty)' : \Illuminate\Support\Str::limit((string) $new, 160) }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </table>
                    </details>
                @elseif(! $l->has_versions)<span class="text-ink-soft">&mdash;</span>
                @else<span class="mr-2 text-ink-soft">&mdash;</span>@endif
                @if($l->has_versions)<a class="mt-3 inline-block rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold hover:bg-gray-50 {{ $l->changes ? '' : 'ml-1 mt-0' }}" href="{{ route('admin.history.show', $l->id) }}">{{ $canRestore ? 'Restore this version' : 'Compare versions' }}</a>@endif
            </td>
        </tr>
    @empty<tr><td colspan="5" class="p-6 text-ink-soft">Nothing recorded yet. Changes made in the admin from now on will appear here.</td></tr>@endforelse</tbody></table></div>

@if($logs->total() > 0)
<nav class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm" aria-label="History pages">
    <p class="text-ink-soft">Showing <b>{{ $logs->firstItem() }}</b> to <b>{{ $logs->lastItem() }}</b> of <b>{{ $logs->total() }}</b> entries</p>
    @if($logs->hasPages())
    <ul class="flex flex-wrap items-center gap-1">
        <li>@if($logs->onFirstPage())<span class="inline-block rounded-lg border px-3 py-2 text-gray-400">&laquo; Previous</span>@else<a class="inline-block rounded-lg border bg-white px-3 py-2 font-semibold hover:bg-gray-50" href="{{ $logs->previousPageUrl() }}" rel="prev">&laquo; Previous</a>@endif</li>
        @foreach($logs->onEachSide(1)->linkCollection()->slice(1, -1) as $link)
            <li>@if(! $link['url'])<span class="inline-block px-2 py-2 text-gray-500">&hellip;</span>
                @elseif($link['active'])<span class="inline-block rounded-lg bg-brand-navy px-3.5 py-2 font-bold text-white" aria-current="page">{{ $link['label'] }}</span>
                @else<a class="inline-block rounded-lg border bg-white px-3.5 py-2 font-semibold hover:bg-gray-50" href="{{ $link['url'] }}" aria-label="Page {{ $link['label'] }}">{{ $link['label'] }}</a>@endif</li>
        @endforeach
        <li>@if($logs->hasMorePages())<a class="inline-block rounded-lg border bg-white px-3 py-2 font-semibold hover:bg-gray-50" href="{{ $logs->nextPageUrl() }}" rel="next">Next &raquo;</a>@else<span class="inline-block rounded-lg border px-3 py-2 text-gray-400">Next &raquo;</span>@endif</li>
    </ul>
    @endif
</nav>
@endif
@endsection
