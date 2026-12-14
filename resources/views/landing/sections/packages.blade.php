@php $list = collect($s['slugs'])->map(fn ($slug) => $packagesBySlug[$slug] ?? null)->filter(); @endphp
<section aria-labelledby="s{{ $n }}">
    <div class="container-x py-14 lg:py-20">
        <div class="mx-auto max-w-3xl text-center">
            <h2 id="s{{ $n }}" class="ty-packages-title">{{ $s['title'] }}</h2>
            <p class="ty-packages-lead mt-4 text-ink-soft">{{ $s['text'] }}</p>
        </div>
        <div class="mt-9 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($list as $p)<x-package-card :package="$p"/>@endforeach
        </div>
    </div>
</section>
