@php $list = collect($s['slugs'])->map(fn ($slug) => $packagesBySlug[$slug] ?? null)->filter(); @endphp
<section class="bg-brand-cream" aria-labelledby="s{{ $n }}">
    <div class="container-x py-14 lg:py-20">
        <div class="mx-auto max-w-3xl text-center">
            <h2 id="s{{ $n }}" class="ty-packages-title">{{ $s['title'] }}</h2>
            <p class="ty-packages-lead mt-4 text-ink-soft">{{ $s['text'] }}</p>
        </div>
        <div class="mt-9 flex snap-x snap-mandatory gap-5 overflow-x-auto pb-3" data-carousel="all">
            @foreach($list as $p)<x-package-card :package="$p" class="w-[85%] shrink-0 snap-start sm:w-[calc(50%-.65rem)] lg:w-[calc(33.333%-.85rem)]"/>@endforeach
        </div>
    </div>
</section>
