@extends('layouts.app')
@section('flush_footer', '1')

@section('content')
@php
    // editable in Admin > Pages > Home; empty fields use the text copied from gofrancetours.com
    $copy = fn (string $k) => ($page->data[$k] ?? '') ?: \App\Http\Controllers\Admin\PageController::HOME_TEXT[$k][1];
    preg_match('/^(.*?)\s*(?:\*(.+?)\*)?\s*$/u', $copy('hero_h1'), $h1);
@endphp
@include('partials.fr.survey-hero', ['title' => $h1[1] ?? $copy('hero_h1'), 'accent' => $h1[2] ?? null, 'sub' => $copy('hero_sub'), 'photo' => $page->data['hero_image'] ?? null, 'design' => 'home-hero', 'stats' => true, 'badge' => 'Excellent • 182+ reviews on Google'])
{{-- The four promises and the moving package names are not on the source's phone home page (other pages keep them). --}}
<div class="max-sm:hidden">
    @include('partials.fr.trust')
    @include('partials.fr.ticker')
</div>

{{-- Two equal columns measured on the source (1390px wide, 40px gap): the photo stretches to the height of the text,
     and the headline wraps inside 395px. On phones the photo is a fixed 260px strip above the text. --}}
<section class="max-sm:hidden" aria-labelledby="explore-title">
    <div class="container-x grid gap-5 py-[45px] md:grid-cols-2 md:gap-10 md:py-[90px]">
        <div class="relative h-[260px] md:h-auto">
            <x-design-picture name="home-explore" alt="Colourful harbour town on the French Riviera" sizes="(min-width: 768px) 50vw, 100vw" class="absolute inset-0 h-full w-full rounded-[5px] object-cover"/>
        </div>
        <div class="mobile-center md:p-2.5">
            <h2 id="explore-title" class="ty-explore-title mx-auto max-w-[395px] md:mx-0">Explore France: A World of Discovery Awaits</h2>
            <p class="ty-explore-text mt-5 text-base leading-normal text-ink-soft md:text-lg">A journey through France is more than a vacation — it’s a chance to experience iconic places, rich culture, and everyday French life, all done properly. At Go France Tours, we design thoughtfully curated journeys that feel personal, effortless, and deeply rewarding, creating memories that stay with you long after you return home.</p>
            <button type="button" class="btn btn-primary btn-cta mt-6 md:mt-11" @click="$store.modal.show()">Get Quote Now!</button>
        </div>
    </div>
</section>

{{-- Measured on the source: three 420px cards with a 30px gap, 220px photo with the 100px tour type icon hanging half
     below it (85px under 1025px wide, where the cards stack in one column). On phones they are a looping slider, as on
     the source: one card without its description, the next one peeking in from the right. --}}
<section class="bg-brand-cream" aria-labelledby="ways-title">
    <div class="container-x py-[45px] text-center md:py-[90px]">
        <h2 id="ways-title" class="ty-ways-title mx-auto max-w-[266px] md:max-w-none">{{ $copy('tours_title') }}</h2>
        <p class="ty-ways-lead mx-auto mt-2.5 max-w-[310px] text-ink-soft md:mt-5 md:max-w-[775px]">{!! str_replace(e($site['brand_name']), '<strong>'.e($site['brand_name']).'</strong>', e($copy('tours_intro'))) !!}</p>
        <div class="mt-[54px] md:mt-[94px]" data-loop-carousel="(max-width: 39.99rem)" data-dot-label="tour type" role="group" aria-label="Tour types">
        <div class="peek-viewport" data-loop-view>
        <ul class="peek-track text-left sm:grid sm:gap-[30px] md:max-[1025px]:mx-auto md:max-[1025px]:max-w-[326px] min-[1025px]:grid-cols-3" data-loop-track>
            @foreach($tourTypes as $t)
                @php $reviews = ['self-drive' => 24, 'chauffeur-driven' => 28, 'coach-tours' => 25][$t->slug] ?? null; @endphp
                <li class="flex flex-col overflow-hidden rounded-[10px] bg-white shadow-[0_5px_20px_-6px_rgb(0_0_0/0.18)]">
                    <div class="relative z-10">
                        <a href="{{ route('tours.show', $t->slug) }}" tabindex="-1" aria-hidden="true"><x-picture :path="$t->image" alt="" sizes="(min-width: 1025px) 420px, 100vw" class="h-[240px] w-full object-cover md:h-[220px]"/></a>
                        @if(is_file(public_path("images/france/icon-{$t->slug}.webp")))
                            <x-design-picture :name="'icon-'.$t->slug" alt="" class="absolute -bottom-[50px] right-[15px] size-[85px] rounded-full max-sm:-bottom-[37px] max-sm:size-[65px] min-[1025px]:right-[25px] min-[1025px]:size-[100px]"/>
                        @endif
                    </div>
                    <div class="flex flex-1 flex-col p-[15px] md:p-5">
                        <h3 class="ty-way-title text-brand-link"><a href="{{ route('tours.show', $t->slug) }}">{{ $t->name }}</a></h3>
                        <p class="ty-way-meta mt-[5px] flex items-center gap-[10px] text-brand-blue"><x-trust-icon name="calendar" class="size-[18px] shrink-0"/> Custom Built Itinerary</p>
                        @if($reviews)<p class="ty-way-reviews mt-[5px] flex h-6 items-center gap-2 text-brand-blue"><x-five-stars class="!text-brand-star-yellow [&_svg]:!size-3.5"/> <span class="underline">{{ $reviews }} reviews</span></p>@endif
                        <p class="ty-way-text mb-[15px] mt-[15px] border-t border-[#bdbdbd] pt-5 text-brand-link max-sm:mb-0 max-sm:pt-6 md:mb-[25px]"><span class="max-sm:hidden">{{ $t->summary }}</span></p>
                        <div class="mt-auto">
                            <a href="{{ route('tours.show', $t->slug) }}" class="ty-way-more block w-fit border-b border-brand-gold pb-0.5 text-brand-blue" aria-label="Explore {{ $t->name }}">Explore {{ $t->name }}</a>
                            <button type="button" class="btn btn-primary btn-card mt-5 md:mt-10" data-title="Get a quote: {{ $t->name }}" data-prefill="Interested in: {{ $t->name }}." @click="$store.modal.show({...$el.dataset})">Get a Quote</button>
                            <button type="button" class="btn btn-outline-red btn-card mt-[15px]" data-title="Ask us a question" data-prefill="Question about {{ $t->name }}: " @click="$store.modal.show({...$el.dataset})">Ask Us A Question</button>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        </div>
        <div class="peek-dots" data-dots></div>
        </div>
    </div>
</section>

<div class="max-sm:hidden">
    @include('partials.fr.why')
</div>

{{-- Measured on the source: three bands (cream, white, cream), a tour type tile beside a looping carousel (two cards
     from 1024px, one below), tile on the right in the middle row. The first row's bars are thinner, as on the source.
     Phones have no carousel: every package of the type, stacked under the tile, five to a page with a count. --}}
<section aria-labelledby="top-title">
    <div class="bg-brand-cream">
        <div class="mobile-center container-x pt-[45px] md:pt-[90px]">
            <h2 id="top-title" class="ty-top-title max-sm:mx-auto max-sm:max-w-[281px]">{{ $copy('featured_title') }}</h2>
            <p class="ty-top-lead mt-3 max-sm:px-[30px] max-w-[775px] text-ink-soft md:mt-5">{{ $copy('featured_intro') }}</p>
        </div>
    </div>
    @foreach($tourTypes as $t)
        @php $all = $packages->where('tour_type_id', $t->id)->values(); $rows = $all->take(6); $flip = $loop->iteration === 2; @endphp
        @continue($rows->isEmpty())
        <div class="{{ $flip ? 'bg-white' : 'bg-brand-cream' }}">
            <div class="container-x grid gap-5 pb-[45px] md:pb-[90px] {{ $loop->first ? 'pt-[30px] md:pt-[50px]' : 'pt-[75px] md:pt-[120px]' }} {{ $flip ? 'md:max-[1025px]:grid-cols-[3fr_2fr] min-[1025px]:grid-cols-[863fr_437fr]' : 'md:max-[1025px]:grid-cols-[2fr_3fr] min-[1025px]:grid-cols-[437fr_863fr]' }}">
                <a href="{{ route('tours.show', $t->slug) }}" class="relative isolate flex min-h-56 min-w-0 flex-col items-center justify-end overflow-hidden p-6 text-center text-white {{ $flip ? 'md:order-last' : '' }}">
                    <x-design-picture :name="'row-'.$t->slug" alt="" sizes="(min-width: 768px) 33vw, 100vw" class="absolute inset-0 -z-10 h-full w-full object-cover"/>
                    <span class="absolute inset-0 -z-10 bg-gradient-to-t from-ink/85 to-ink/20"></span>
                    <x-design-picture :name="'tile-'.$t->slug" alt=""/>
                    @php [$tileTitle, $tileLine] = ['self-drive' => ['Self-Drive Tours Packages', 'Enjoy Freedom & Flexibility'], 'chauffeur-driven' => ['Chauffeur Driven Packages', 'Enjoy Comfort & Luxury'],
                        'coach-tours' => ['Coach Tours Packages', 'Relax & Explore with Others']][$t->slug] ?? [$t->name.' Packages', '']; @endphp
                    <h3 class="ty-tile-title mt-3">{{ $tileTitle }}</h3>
                    <p class="ty-tile-text mt-1 text-sm">{{ $tileLine }}</p>
                </a>
                <div class="tour-carousel max-sm:hidden {{ $loop->first ? '' : 'tour-carousel-bold' }}" data-loop-carousel="(min-width: 40rem)" role="group" aria-roledescription="carousel" aria-label="{{ $t->name }} packages">
                    <div class="tour-viewport">
                        <ul class="tour-track">
                            @foreach($rows as $p)<x-tour-slide :package="$p"/>@endforeach
                        </ul>
                    </div>
                    <button type="button" class="tour-arrow tour-arrow-prev" data-step="-1" aria-label="Previous package" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button>
                    <button type="button" class="tour-arrow tour-arrow-next" data-step="1" aria-label="Next package" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>
                    <div class="tour-dots" data-dots></div>
                </div>
                @include('partials.fr.package-pages', ['list' => $all, 'label' => $t->name])
            </div>
        </div>
    @endforeach
</section>

@include('partials.fr.counters')

{{-- Measured on the source: three columns 20px apart, each a 270px and a 500px tile in alternating order. Hidden on phones, as on the source. --}}
<section class="max-sm:hidden" aria-labelledby="gallery-title">
    <div class="container-x pt-[30px] pb-[30px] text-center md:py-[90px]" x-data="autoSlide(5000)">
        <h2 id="gallery-title" class="ty-gallery-title text-brand-blue">Gallery</h2>
        <p class="ty-gallery-lead mx-auto mt-5 max-w-[900px] text-ink-soft">Step into the beauty of France through our gallery. Each photo tells a story of breathtaking landscapes, vibrant culture, and unforgettable adventures</p>
        <ul x-ref="row" class="mt-[30px] flex snap-x snap-mandatory gap-2.5 overflow-x-auto [scrollbar-width:none] max-md:-mx-1.5 md:mt-[50px] md:grid md:grid-flow-col md:grid-cols-3 md:grid-rows-[270px_210px_270px] md:gap-5 md:overflow-visible">
            @foreach([['notre-dame', 'Notre Dame Cathedral', ''], ['alsace', 'Vineyards in Alsace', 'md:row-span-2'], ['sacre-coeur', 'Sacré-Cœur Basilica', 'md:row-span-2'],
                ['gordes', 'Gordes', ''], ['louvre', 'Louvre Pyramid', ''], ['valensole', 'Lavender Fields in Valensole', 'md:row-span-2']] as [$file, $caption, $tall])
                <li class="group relative h-[290px] w-full md:h-auto shrink-0 snap-center overflow-hidden md:w-auto md:min-w-0 {{ $tall }}">
                    <x-design-picture :name="'gallery-'.$file" :alt="$caption" sizes="(min-width: 768px) 50vw, 100vw" class="absolute inset-0 h-full w-full object-cover"/>
                    <span class="absolute inset-0 bg-gradient-to-b from-transparent from-70% to-brand-blue opacity-80 transition group-hover:bg-brand-night group-hover:bg-none group-hover:opacity-50" aria-hidden="true"></span>
                    <span class="ty-gallery-caption absolute inset-x-0 bottom-0 p-2.5 text-left text-white">{{ $caption }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>

@include('partials.fr.reviews', ['testimonials' => $testimonials, 'peek' => true])
@include('partials.fr.booking', ['peek' => true])
@include('partials.fr.partners')
<div class="max-sm:hidden">
    @include('partials.fr.articles', ['posts' => $posts])
</div>
@endsection
