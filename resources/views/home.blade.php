@extends('layouts.app')
@section('flush_footer', '1')

@section('content')
@php
    // editable in Admin > Pages > Home; empty fields use the text copied from gofrancetours.com
    $copy = fn (string $k) => ($page->data[$k] ?? '') ?: \App\Http\Controllers\Admin\PageController::HOME_TEXT[$k][1];
    preg_match('/^(.*?)\s*(?:\*(.+?)\*)?\s*$/u', $copy('hero_h1'), $h1);
@endphp
@include('partials.fr.survey-hero', ['title' => $h1[1] ?? $copy('hero_h1'), 'accent' => $h1[2] ?? null, 'sub' => $copy('hero_sub'), 'photo' => $page->data['hero_image'] ?? null, 'design' => 'home-hero', 'stats' => true, 'badge' => 'Excellent • 182+ reviews on Google'])
@include('partials.fr.trust')
@include('partials.fr.ticker')

{{-- Two equal columns measured on the source (1390px wide, 40px gap): the photo stretches to the height of the text,
     and the headline wraps inside 395px. On phones the photo is a fixed 260px strip above the text. --}}
<section aria-labelledby="explore-title">
    <div class="container-x grid gap-5 py-[45px] md:grid-cols-2 md:gap-10 md:py-[90px]">
        <div class="relative h-[260px] md:h-auto">
            <x-design-picture name="home-explore" alt="Colourful harbour town on the French Riviera" sizes="(min-width: 768px) 50vw, 100vw" class="absolute inset-0 h-full w-full rounded-[5px] object-cover"/>
        </div>
        <div class="mobile-center md:p-2.5">
            <h2 id="explore-title" class="ty-explore-title mx-auto max-w-[395px] md:mx-0">Explore France: A World of Discovery Awaits</h2>
            <p class="ty-explore-text mt-5 text-base leading-normal text-ink-soft md:text-lg">A journey through France is more than a vacation — it’s a chance to experience iconic places, rich culture, and everyday French life, all done properly. At Go France Tours, we design thoughtfully curated journeys that feel personal, effortless, and deeply rewarding, creating memories that stay with you long after you return home.</p>
            <button type="button" class="btn btn-primary btn-lg mt-6 md:mt-11" @click="$store.modal.show()">Get Quote Now!</button>
        </div>
    </div>
</section>

{{-- Measured on the source: three 420px cards with a 30px gap, 220px photo with the 100px tour type icon hanging half
     below it (85px under 1025px wide, where the cards stack in one column). --}}
<section class="bg-brand-cream" aria-labelledby="ways-title">
    <div class="container-x py-[45px] text-center md:py-[90px]">
        <h2 id="ways-title" class="ty-ways-title mx-auto max-w-[266px] md:max-w-none">{{ $copy('tours_title') }}</h2>
        <p class="ty-ways-lead mx-auto mt-2.5 max-w-[310px] text-ink-soft md:mt-5 md:max-w-[775px]">{!! str_replace(e($site['brand_name']), '<strong>'.e($site['brand_name']).'</strong>', e($copy('tours_intro'))) !!}</p>
        <ul class="mt-[54px] grid gap-[30px] text-left md:mt-[94px] md:max-[1025px]:mx-auto md:max-[1025px]:max-w-[326px] min-[1025px]:grid-cols-3">
            @foreach($tourTypes as $t)
                @php $reviews = ['self-drive' => 24, 'chauffeur-driven' => 28, 'coach-tours' => 25][$t->slug] ?? null; @endphp
                <li class="flex flex-col overflow-hidden rounded-[10px] bg-white shadow-[0_5px_20px_-6px_rgb(0_0_0/0.18)]">
                    <div class="relative z-10">
                        <a href="{{ route('tours.show', $t->slug) }}" tabindex="-1" aria-hidden="true"><x-picture :path="$t->image" alt="" sizes="(min-width: 1025px) 420px, 100vw" class="h-[240px] w-full object-cover md:h-[220px]"/></a>
                        @if(is_file(public_path("images/france/icon-{$t->slug}.webp")))
                            <x-design-picture :name="'icon-'.$t->slug" alt="" class="absolute -bottom-[50px] right-[15px] size-[85px] rounded-full min-[1025px]:right-[25px] min-[1025px]:size-[100px]"/>
                        @endif
                    </div>
                    <div class="flex flex-1 flex-col p-[15px] md:p-5">
                        <h3 class="ty-way-title text-brand-link"><a href="{{ route('tours.show', $t->slug) }}">{{ $t->name }}</a></h3>
                        <p class="ty-way-meta mt-[5px] flex items-center gap-[10px] text-brand-blue"><x-trust-icon name="calendar" class="size-[18px] shrink-0"/> Custom Built Itinerary</p>
                        @if($reviews)<p class="ty-way-reviews mt-[5px] flex h-6 items-center gap-2 text-brand-blue"><x-five-stars class="!text-brand-star-yellow [&_svg]:!size-3.5"/> <span class="underline">{{ $reviews }} reviews</span></p>@endif
                        <p class="ty-way-text mb-[15px] mt-[15px] border-t border-[#bdbdbd] pt-5 text-brand-link md:mb-[25px]">{{ $t->summary }}</p>
                        <div class="mt-auto">
                            <a href="{{ route('tours.show', $t->slug) }}" class="ty-way-more block w-fit border-b border-brand-gold pb-0.5 text-brand-blue" aria-label="More info about {{ $t->name }}">More Info</a>
                            <button type="button" class="btn btn-primary btn-card mt-5 md:mt-10" data-title="Get a quote: {{ $t->name }}" data-prefill="Interested in: {{ $t->name }}." @click="$store.modal.show({...$el.dataset})">Get a Quote</button>
                            <button type="button" class="btn btn-outline-red btn-card mt-[15px]" data-title="Ask us a question" data-prefill="Question about {{ $t->name }}: " @click="$store.modal.show({...$el.dataset})">Ask Us A Question</button>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>

@include('partials.fr.why')

{{-- Measured on the source: three bands (cream, white, cream), a tour type tile beside a looping carousel (two cards
     from 1024px, one below), tile on the right in the middle row. The first row's bars are thinner, as on the source. --}}
<section aria-labelledby="top-title">
    <div class="bg-brand-cream">
        <div class="mobile-center container-x pt-[45px] md:pt-[90px]">
            <h2 id="top-title" class="ty-top-title">{{ $copy('featured_title') }}</h2>
            <p class="ty-top-lead mt-3 max-w-[775px] text-ink-soft md:mt-5">{{ $copy('featured_intro') }}</p>
        </div>
    </div>
    @foreach($tourTypes as $t)
        @php $rows = $packages->where('tour_type_id', $t->id)->take(6)->values(); $flip = $loop->iteration === 2; @endphp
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
                <div class="tour-carousel {{ $loop->first ? '' : 'tour-carousel-bold' }}" data-loop-carousel role="group" aria-roledescription="carousel" aria-label="{{ $t->name }} packages">
                    <div class="tour-viewport">
                        <ul class="tour-track">
                            @foreach($rows as $p)<x-tour-slide :package="$p"/>@endforeach
                        </ul>
                    </div>
                    <button type="button" class="tour-arrow tour-arrow-prev" data-step="-1" aria-label="Previous package" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button>
                    <button type="button" class="tour-arrow tour-arrow-next" data-step="1" aria-label="Next package" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>
                    <div class="tour-dots" data-dots></div>
                </div>
            </div>
        </div>
    @endforeach
</section>

<section class="relative isolate overflow-hidden bg-brand-navy-dark" aria-labelledby="adventure-title">
    <x-design-picture name="adventure" alt="" sizes="100vw" class="absolute inset-0 -z-10 h-full w-full object-cover"/>
    <div class="absolute inset-0 -z-10 bg-brand-navy-dark/40"></div>
    <div class="container-x py-[45px] text-center text-white md:py-[120px]">
        <h2 id="adventure-title" class="font-sans text-[25px] font-bold leading-[1.2] text-white md:text-[40px]">Embark on Your Next Adventure<br class="max-md:hidden"> Book Your Dream Tour Today!</h2>
        {{-- number first, then its label: the order it is read and copied in --}}
        <ul class="mx-auto mt-10 grid max-w-[740px] grid-cols-2 gap-5 md:grid-cols-4 md:mt-[50px]">
            @foreach([[214, 'France', 'Locations'], [149, 'Private', 'Tours'], [12, 'Personal', 'Advisors'], [7, 'Days', 'Support']] as [$n, $first, $second])
                <li class="flex min-h-[120px] flex-col items-center rounded-[15px] border-2 border-white px-2 py-[15px] md:min-h-[182px] md:py-[30px]">
                    <span class="text-[30px] font-bold leading-none md:text-[49px]" data-count-to="{{ $n }}">{{ $n }}</span>
                    <span class="mt-3 text-base uppercase leading-[1.2] md:mt-[26px] md:text-lg">{{ $first }}<br> {{ $second }}</span>
                </li>
            @endforeach
        </ul>
        <button type="button" class="btn btn-cream mt-10" @click="$store.modal.show()">Get Quote Now!</button>
    </div>
</section>

{{-- Measured on the source: three columns 20px apart, each a 270px and a 500px tile in alternating order; a carousel on phones. --}}
<section aria-labelledby="gallery-title">
    <div class="container-x pt-[30px] pb-[45px] text-center md:py-[90px]">
        <h2 id="gallery-title" class="ty-gallery-title text-brand-blue">Gallery</h2>
        <p class="ty-gallery-lead mx-auto mt-5 max-w-[900px] text-ink-soft">Step into the beauty of France through our gallery. Each photo tells a story of breathtaking landscapes, vibrant culture, and unforgettable adventures</p>
        <ul class="mt-[30px] flex snap-x snap-mandatory gap-2.5 overflow-x-auto md:mt-[50px] md:grid md:grid-flow-col md:grid-cols-3 md:grid-rows-[270px_210px_270px] md:gap-5 md:overflow-visible" data-carousel="md">
            @foreach([['notre-dame', 'Notre Dame Cathedral', ''], ['alsace', 'Vineyards in Alsace', 'md:row-span-2'], ['sacre-coeur', 'Sacré-Cœur Basilica', 'md:row-span-2'],
                ['gordes', 'Gordes', ''], ['louvre', 'Louvre Pyramid', ''], ['valensole', 'Lavender Fields in Valensole', 'md:row-span-2']] as [$file, $caption, $tall])
                <li class="group relative aspect-[4/3] w-full shrink-0 snap-center overflow-hidden md:aspect-auto md:w-auto md:min-w-0 {{ $tall }}">
                    <x-design-picture :name="'gallery-'.$file" :alt="$caption" sizes="(min-width: 768px) 50vw, 100vw" class="absolute inset-0 h-full w-full object-cover"/>
                    <span class="absolute inset-0 bg-gradient-to-b from-transparent from-70% to-brand-blue opacity-80 transition group-hover:bg-brand-night group-hover:bg-none group-hover:opacity-50" aria-hidden="true"></span>
                    <span class="ty-gallery-caption absolute inset-x-0 bottom-0 p-2.5 text-left text-white">{{ $caption }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>

@include('partials.fr.reviews', ['testimonials' => $testimonials])
@include('partials.fr.booking')
@include('partials.fr.partners')
@include('partials.fr.articles', ['posts' => $posts])
@include('partials.fr.cta')
@endsection
