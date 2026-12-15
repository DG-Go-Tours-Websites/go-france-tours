@extends('layouts.app')
@section('solid_header', '1')

@section('content')
{{-- 1290px like the source (not the site's 1390px), with the body text inset another 10px. Phones: one 16px margin for
     photo, title and text, a smaller title, roomier text and lists, and previous / next in one compact row. --}}
<article class="container-x !max-w-[calc(1290px+3rem)] py-6 max-sm:py-4 lg:py-8">
    @if($post->image)<x-picture :path="$post->image" alt="" sizes="(min-width: 1290px) 1290px, 100vw" :priority="true" class="aspect-[129/50] w-full object-cover max-sm:aspect-[4/3] max-sm:rounded-lg"/>@endif
    <h1 class="ty-article-title mt-6 text-brand-blue max-sm:mt-5">{{ $post->title }}</h1>
    <p class="ty-article-meta mt-3 flex flex-wrap items-center gap-x-4 text-ink-soft">
        <span class="flex items-center gap-1.5"><x-icon name="calendar" class="size-4 text-brand-olive"/><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('F j, Y') }}</time></span>
    </p>
    <div class="ty-article-body prose-ggt mt-6 !max-w-none sm:px-[10px] [&_figure]:my-6 [&_h2]:text-brand-blue [&_h3]:text-brand-blue [&_img]:h-auto [&_img]:w-full">{!! $post->body !!}</div>

    @if($previous || $next)
        {{-- Phones (as on the source): one row, a chevron at each outer edge, titles cut to one line, a rule between --}}
        <nav class="mt-10 grid grid-cols-2 border-t border-gray-300 pt-5 max-sm:border-dashed max-sm:border-gray-400 sm:gap-6" aria-label="More posts">
            <div class="min-w-0 max-sm:pr-3">@if($previous)<a href="{{ route('blog.show', $previous->slug) }}" class="group flex items-center gap-3 max-sm:min-h-11" rel="prev">
                <svg viewBox="0 0 12 20" class="h-5 w-3 shrink-0 text-brand-blue sm:hidden" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M10 2 2 10l8 8"/></svg>
                <span class="min-w-0"><span class="block text-sm font-bold uppercase text-brand-blue"><span class="max-sm:hidden">&lsaquo; </span>Previous</span>
                <span class="block text-sm text-ink-soft group-hover:text-brand-red max-sm:truncate max-sm:text-xs">{{ $previous->title }}</span></span></a>@endif</div>
            <div class="min-w-0 border-l border-gray-300 text-right max-sm:pl-3 sm:pl-6">@if($next)<a href="{{ route('blog.show', $next->slug) }}" class="group flex items-center justify-end gap-3 max-sm:min-h-11" rel="next">
                <span class="min-w-0"><span class="block text-sm font-bold uppercase text-brand-blue">Next<span class="max-sm:hidden"> &rsaquo;</span></span>
                <span class="block text-sm text-ink-soft group-hover:text-brand-red max-sm:truncate max-sm:text-xs">{{ $next->title }}</span></span>
                <svg viewBox="0 0 12 20" class="h-5 w-3 shrink-0 text-brand-blue sm:hidden" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m2 2 8 8-8 8"/></svg></a>@endif</div>
        </nav>
    @endif
</article>
@endsection
