@extends('admin.layout')
@section('title', 'Confirm restore')
@section('heading', 'Confirm restore')

@section('content')
<div class="max-w-3xl rounded-xl bg-white p-5 shadow">
    <p class="font-bold">You are about to restore {{ strtolower($log->subject_type) }} “{{ $log->subject_label }}” to the version {{ $r->version === 'before' ? 'before' : 'saved by' }} the change of {{ $log->created_at?->format('d M Y, H:i') }}.</p>

    @if($fields)
        <p class="mt-3">These fields will be overwritten:</p>
        <ul class="mt-1 list-disc pl-6">@foreach($fields as $f)<li>{{ ucfirst(str_replace('_', ' ', $f)) }}</li>@endforeach</ul>
    @endif

    @if($warnings)
        <div class="mt-4 rounded-lg border border-yellow-600 bg-yellow-50 p-3" role="alert">
            <p class="font-bold">Check before you restore:</p>
            <ul class="list-disc pl-5 text-sm">@foreach($warnings as $w)<li>{{ $w }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.history.restore', $log) }}" class="mt-5">
        @csrf
        <input type="hidden" name="version" value="{{ $r->version }}">
        @foreach($fields as $f)<input type="hidden" name="fields[]" value="{{ $f }}">@endforeach
        @if($slugTaken || $errors->has('new_slug'))
            <label class="mb-4 block font-bold">The address “{{ $slug }}” is used by another item. Enter a new one:
                <input type="text" name="new_slug" value="{{ old('new_slug', $slug.'-restored') }}" class="field-input mt-1" required maxlength="150"></label>
        @endif
        <button class="btn btn-primary">Yes, restore</button>
        <a class="btn btn-outline" href="{{ route('admin.history.show', [$log, 'version' => $r->version]) }}">Cancel</a>
    </form>
</div>
@endsection
