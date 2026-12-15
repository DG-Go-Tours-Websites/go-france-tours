{{-- Measured on the source: 240px photo over a blue body (30px padding, 210px high at least) with gold icons and rule. --}}
<article class="flex w-full flex-col overflow-hidden bg-brand-blue text-white shadow-[0_5px_10px_-4px_rgb(0_0_0/0.17)]">
    <a href="{{ route('blog.show', $post->slug) }}" class="block h-60 overflow-hidden" tabindex="-1" aria-hidden="true">
        <x-picture :path="$post->image" alt="" sizes="(min-width: 1024px) 33vw, (min-width: 768px) 50vw, 100vw" class="h-full w-full object-cover"/>
    </a>
    <div class="flex min-h-[210px] flex-1 flex-col items-start justify-evenly gap-[22px] p-[30px] text-left">
        <p class="ty-post-meta flex flex-wrap items-center text-brand-gold-text">
            @if($post->category)<span class="mr-[15px] flex items-center gap-[5px] border-r border-white/30 pr-[15px]"><x-post-icon name="tags" class="size-3.5"/>{{ str_replace('Self Drive', 'Self-Drive', $post->category) }}</span>@endif
            <time class="flex items-center gap-[5px]" datetime="{{ $post->published_at?->toDateString() }}"><x-post-icon name="calendar" class="size-3.5"/>{{ $post->published_at?->format('F j, Y') }}</time>
        </p>
        <h3 class="ty-post-title"><a href="{{ route('blog.show', $post->slug) }}" class="hover:text-brand-gold">{{ $post->title }}</a></h3>
        <span class="block w-[70%] border-t border-brand-gold" aria-hidden="true"></span>
        <a href="{{ route('blog.show', $post->slug) }}" class="ty-post-more inline-flex items-center gap-[7px] uppercase hover:text-brand-gold" aria-label="Read article: {{ $post->title }}">Read Article<x-post-icon name="arrow" class="size-4"/></a>
    </div>
</article>
