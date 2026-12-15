@extends('admin.auth-layout')
@section('title', 'Temporarily blocked')
@section('eyebrow', 'Security')
@section('heading', 'Too many attempts')
@section('lead', 'There were too many failed sign-in attempts from your network, so sign-in is paused for now.')

@section('body')
<div class="mt-8 rounded-2xl bg-white p-6 shadow-2xl">
    <p class="text-ink-soft">@if($until)You can try again after <b>{{ $until->timezone(config('app.timezone'))->format('g:i a') }}</b>.@else An administrator has to lift the block.@endif</p>
    <p class="mt-3 text-sm text-ink-soft">If this is a mistake, ask an administrator to unblock your address in Admin &gt; Security.</p>
</div>
@endsection
