<article class="card flex w-full flex-col !bg-brand-blue text-white">
    <a href="{{ route('blog.show', $post->slug) }}" class="block aspect-[4/3] overflow-hidden" tabindex="-1" aria-hidden="true">
        <x-picture :path="$post->image" alt="" sizes="(min-width: 768px) 33vw, 100vw" class="h-full w-full object-cover"/>
    </a>
    <div class="flex flex-1 flex-col p-5">
        <p class="ty-post-meta flex flex-wrap gap-x-4 text-xs text-white/85">@if($post->category)<span>{{ $post->category }}</span>@endif<time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->format('F j, Y') }}</time></p>
        <h3 class="ty-post-title mt-2 leading-snug"><a href="{{ route('blog.show', $post->slug) }}" class="hover:underline">{{ $post->title }}</a></h3>
        <a href="{{ route('blog.show', $post->slug) }}" class="ty-post-more mt-auto inline-flex items-center gap-2 pt-4 text-sm font-bold uppercase" aria-label="Read more: {{ $post->title }}">Read More <x-icon name="arrow-right" class="size-4"/></a>
    </div>
</article>
