@extends('layouts.app')
@section('solid_header', '1')
@section('flush_footer', '1')

@section('content')
<article class="container-x max-w-3xl py-10 lg:py-14">
    <p class="ty-article-meta flex flex-wrap gap-x-4 text-sm font-semibold text-brand-red">@if($post->category)<span>{{ $post->category }}</span>@endif<time class="text-ink-soft" datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('F j, Y') }}</time></p>
    <h1 class="ty-article-title mt-3">{{ $post->title }}</h1>
    @if($post->image)<x-picture :path="$post->image" alt="" sizes="(min-width: 768px) 48rem, 100vw" :priority="true" class="mt-6 w-full rounded"/>@endif
    <div class="ty-article-body prose-ggt mt-8 !max-w-none">{!! $post->body !!}</div>
</article>
@include('partials.fr.articles', ['posts' => \App\Models\Post::published()->where('id', '!=', $post->id)->take(3)->get()])
@include('partials.fr.cta')
@endsection
