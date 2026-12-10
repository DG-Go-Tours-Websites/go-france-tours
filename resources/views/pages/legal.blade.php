@extends('layouts.app')
@section('solid_header', '1')

@section('content')
<article class="container-x max-w-4xl py-12 lg:py-16">
    <h1 class="ty-legal-title">{{ $page->title }}</h1>
    <div class="ty-legal-body prose-ggt mt-6 !max-w-none">{!! $content !!}</div>
</article>
@endsection
