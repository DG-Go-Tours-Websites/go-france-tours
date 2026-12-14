@extends('layouts.app')
@section('solid_header', '1')

@section('content')
{{-- 1290px like the source (not the site's 1390px), with the body text inset another 10px --}}
<article class="container-x !max-w-[calc(1290px+3rem)] py-6 max-sm:!px-[10px] lg:py-8">
    @if($post->image)<x-picture :path="$post->image" alt="" sizes="(min-width: 1290px) 1290px, 100vw" :priority="true" class="aspect-[129/50] w-full object-cover max-sm:aspect-[4/3]"/>@endif
    <h1 class="ty-article-title mt-6 text-brand-blue">{{ $post->title }}</h1>
    <p class="ty-article-meta mt-3 flex flex-wrap items-center gap-x-4 text-ink-soft">
        <span class="flex items-center gap-1.5"><x-icon name="calendar" class="size-4 text-brand-olive"/><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('F j, Y') }}</time></span>
    </p>
    <div class="ty-article-body prose-ggt mt-6 !max-w-none px-[10px] [&_figure]:my-6 [&_h2]:text-brand-blue [&_h3]:text-brand-blue [&_img]:h-auto [&_img]:w-full">{!! $post->body !!}</div>

    @if($previous || $next)
        <nav class="mt-10 grid grid-cols-2 gap-6 border-t border-gray-300 pt-5" aria-label="More posts">
            <div>@if($previous)<a href="{{ route('blog.show', $previous->slug) }}" class="group block" rel="prev">
                <span class="block text-sm font-bold uppercase text-brand-blue">&lsaquo; Previous</span>
                <span class="block text-sm text-ink-soft group-hover:text-brand-red">{{ $previous->title }}</span></a>@endif</div>
            <div class="border-l border-gray-300 pl-6 text-right">@if($next)<a href="{{ route('blog.show', $next->slug) }}" class="group block" rel="next">
                <span class="block text-sm font-bold uppercase text-brand-blue">Next &rsaquo;</span>
                <span class="block text-sm text-ink-soft group-hover:text-brand-red">{{ $next->title }}</span></a>@endif</div>
        </nav>
    @endif
</article>
@endsection
