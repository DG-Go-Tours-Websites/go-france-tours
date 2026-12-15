@extends('layouts.app')
@section('flush_footer', '1')

@section('content')
@php
    // The "Last Updated" line of the text is shown under the title, as on the source
    $updated = null;
    if (preg_match('~^\s*<p>\s*(?:<[a-z]+>)*\s*(Last Updated:[^<]+?)\s*(?:</[a-z]+>)*\s*</p>~i', $content, $m)) {
        $updated = $m[1];
        $content = substr($content, strlen($m[0]));
    }
@endphp
<section class="relative isolate flex min-h-[22rem] items-center overflow-hidden bg-brand-navy-dark text-white">
    <div class="absolute inset-0 -z-10">
        <x-design-picture :name="'hero-'.$page->key" :priority="true" class="h-full w-full object-cover"/>
        <div class="absolute inset-0 bg-ink/45"></div>
    </div>
    <div class="container-x pb-12 pt-28 text-center">
        <h1 class="ty-legal-title">{{ $page->title }}</h1>
        @if($updated)<p class="mt-2 text-lg font-semibold">{{ $updated }}</p>@endif
    </div>
</section>

<div class="container-x py-12 lg:py-16">
    <div class="ty-legal-body prose-ggt !max-w-none [&_h2]:text-brand-blue [&_h3]:text-brand-blue">{!! $content !!}</div>
</div>

@include('partials.fr.counters')
@include('partials.fr.reviews', ['variant' => 'light', 'legal' => true])
@include('partials.fr.booking')
@include('partials.fr.partners')
@include('partials.fr.articles')
@endsection
