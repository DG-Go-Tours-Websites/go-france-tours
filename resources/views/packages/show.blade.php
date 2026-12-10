@extends('layouts.app')
@section('flush_footer', '1')

{{-- Package page of gofrancetours.com: survey hero, duration / price / people band, itinerary tabs, enquiry form. --}}
@section('content')
@php
    $p = $package;
    $highlights = $p->highlightItems();
    $tabs = array_filter(['itinerary' => $p->itinerary ? 'Itinerary Details' : null, 'highlights' => $highlights ? 'Tour Highlights' : null,
        'overnights' => $p->overnights ? 'Overnights' : null, 'includes' => $p->inclusions ? 'Package Includes' : null, 'map' => $p->map_image ? 'Map' : null]);
@endphp
<section class="relative isolate overflow-hidden bg-brand-navy-dark text-white">
    <div class="absolute inset-0 -z-10">
        <x-picture :path="$p->coverPath()" alt="" sizes="100vw" :priority="true" class="h-full w-full object-cover"/>
        <div class="absolute inset-0 bg-ink/55"></div>
    </div>
    <div class="container-x grid items-center gap-8 pb-10 pt-28 lg:grid-cols-[1fr_1fr] lg:pt-36">
        <div class="mobile-center">
            <x-icon name="pin" class="size-9 text-brand-gold max-lg:mx-auto"/>
            <h1 class="ty-pkg-title mt-3">{{ $p->title }}</h1>
            <p class="ty-pkg-summary mt-4 text-white/95 sm:text-lg">{{ $p->summary }}</p>
            <ul class="ty-pkg-badges mt-7 grid grid-cols-3 gap-3 text-center text-xs font-semibold sm:text-sm">
                <li>Trusted by<span class="ty-pkg-badge-num block font-display text-lg font-bold text-brand-gold sm:text-2xl">10,000+</span>Luxury Travelers</li>
                @if(($site['google_rating_enabled'] ?? '0') === '1')<li>Rated<span class="ty-pkg-badge-num block font-display text-lg font-bold text-brand-gold sm:text-2xl">{{ $site['google_rating'] }}/5</span>on Google &amp; Trip Advisor</li>@endif
                <li>Tailored Adventure<span class="ty-pkg-badge-num block font-display text-lg font-bold text-brand-gold sm:text-2xl">10 Years</span>for Over</li>
            </ul>
        </div>
        <div class="text-ink"><x-hero-survey/></div>
    </div>
</section>

<section class="bg-brand-olive text-ink" aria-label="Trip facts">
    <dl class="container-x grid grid-cols-3 gap-3 py-4 text-center">
        <div><dt class="ty-fact-label text-xs font-semibold">Duration</dt><dd class="ty-fact-value font-tight text-base font-bold sm:text-2xl">{{ $p->nights + 1 }} Days / {{ $p->nights }} Nights</dd></div>
        <div><dt class="ty-fact-label text-xs font-semibold">Price</dt><dd class="ty-fact-value font-tight text-base font-bold sm:text-2xl">{{ $p->price_from ? '$'.number_format($p->price_from) : 'On request' }}</dd></div>
        @if($p->booked_total)<div><dt class="ty-fact-label text-xs font-semibold uppercase">People Going</dt><dd class="ty-fact-value font-tight text-base font-bold sm:text-2xl">{{ $p->booked_total }} Booked</dd></div>@endif
    </dl>
</section>

@if($tabs)
<section aria-labelledby="itinerary-title" x-data="{ tab: '{{ array_key_first($tabs) }}' }">
    <div class="container-x max-w-5xl py-14">
        <h2 id="itinerary-title" class="ty-itin-title text-center uppercase text-brand-blue">Package Itinerary</h2>
        <div class="mt-8 flex flex-wrap justify-center gap-2" role="tablist">
            @foreach($tabs as $key => $label)
                <button type="button" role="tab" class="ty-tab rounded border-2 border-brand-blue px-4 py-2.5 text-sm font-bold uppercase" @click="tab = '{{ $key }}'"
                        :class="tab === '{{ $key }}' ? 'bg-brand-blue text-white' : 'bg-white text-brand-blue'" :aria-selected="(tab === '{{ $key }}').toString()">{{ $label }}</button>
            @endforeach
        </div>

        @if($p->itinerary)
            <div x-show="tab === 'itinerary'" class="mt-9">
                <h3 class="ty-itin-h3">Itinerary Details</h3>
                <ol class="mt-6 border-l-2 border-brand-blue/30">
                    @foreach($p->itinerary as $day)
                        @php $photos = array_slice(array_filter($day['images'] ?? []), 0, 2); @endphp
                        <li class="relative pb-8 pl-6 {{ $photos ? 'md:grid md:grid-cols-[6fr_5fr] md:items-start md:gap-6' : '' }}">
                            <span class="absolute -left-[7px] top-1.5 size-3 rounded-full bg-brand-red" aria-hidden="true"></span>
                            <div class="{{ $photos ? 'md:order-2' : '' }}">
                                <p class="ty-day-num text-sm font-bold uppercase text-brand-red">Day {{ $loop->iteration }}</p>
                                <h4 class="ty-day-title mt-1 text-lg font-bold">{{ $day['title'] ?? '' }}</h4>
                                @foreach(preg_split('/\R+/', trim((string) ($day['body'] ?? ''))) as $para)<p class="ty-day-text mt-2 text-sm leading-relaxed text-ink-soft">{{ $para }}</p>@endforeach
                            </div>
                            @if($photos)
                                <div class="mt-4 grid gap-3 md:mt-0">
                                    @foreach($photos as $img)<x-picture :path="$img" alt="" sizes="(min-width: 768px) 34rem, 90vw" class="aspect-video w-full rounded object-cover"/>@endforeach
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif

        @if($highlights)
            <div x-show="tab === 'highlights'" x-cloak class="mt-9 space-y-8">
                @foreach($highlights as $h)
                    <div>
                        <h3 class="ty-highlight-title">{{ $h['title'] }}</h3>
                        <ul class="mt-3 space-y-1.5 text-sm">
                            @foreach(array_filter(preg_split('/\R+/', $h['text'])) as $line)<li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-blue"/>{{ $line }}</li>@endforeach
                        </ul>
                        @if($h['image'] || $h['image2'])
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                @foreach(array_filter([$h['image'], $h['image2']]) as $img)<x-picture :path="$img" alt="" sizes="(min-width: 640px) 28rem, 90vw" class="aspect-video w-full rounded object-cover"/>@endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if($p->overnights)
            <div x-show="tab === 'overnights'" x-cloak class="mt-9">
                <h3 class="ty-itin-h3">Overnights</h3>
                <ul class="mt-4 space-y-2">
                    @foreach($p->overnights as $o)<li class="flex gap-2"><x-icon name="bed" class="mt-1 size-5 shrink-0 text-brand-blue"/>{{ is_array($o) ? ($o['place'] ?? '') : $o }}</li>@endforeach
                </ul>
                @if($p->overnight_note)<p class="mt-4 text-sm text-ink-soft">{{ $p->overnight_note }}</p>@endif
            </div>
        @endif

        @if($p->inclusions)
            <div x-show="tab === 'includes'" x-cloak class="mt-9">
                <h3 class="ty-itin-h3">Package Includes</h3>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach($p->inclusions as $line)
                        @if(str_ends_with(trim($line), ':'))<li class="pt-3 text-base font-bold">{{ $line }}</li>
                        @else<li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-blue"/>{{ $line }}</li>@endif
                    @endforeach
                </ul>
                @if($p->exclusions)<h4 class="mt-6 font-bold">Not included</h4><ul class="mt-2 list-disc pl-5 text-sm">@foreach($p->exclusions as $line)<li>{{ $line }}</li>@endforeach</ul>@endif
            </div>
        @endif

        @if($p->map_image)
            <div x-show="tab === 'map'" x-cloak class="mt-9"><x-picture :path="$p->map_image" :alt="'Route map: '.$p->title" sizes="(min-width: 1024px) 60rem, 95vw" class="mx-auto w-full rounded"/></div>
        @endif
    </div>
</section>
@endif

<section class="bg-brand-blue" aria-labelledby="enquire-title">
    <div class="container-x max-w-3xl py-12">
        <div class="rounded bg-white p-5 sm:p-8">
            <h2 id="enquire-title" class="ty-enquire-title mb-5 text-center">Enquire Now</h2>
            <x-enquiry-form form-id="package-enquiry" form-name="package_quote" :package="$p" :extras="true" submit-label="Submit Enquiry"/>
        </div>
    </div>
</section>

@if($p->faqs->isNotEmpty())@include('partials.fr.faqs', ['faqs' => $p->faqs, 'title' => 'Questions about this trip'])@endif

@if($related->isNotEmpty())
    <section class="bg-brand-cream" aria-labelledby="related-title">
        <div class="container-x py-14">
            <h2 id="related-title" class="mb-8 text-center !font-sans">You may also like these trips</h2>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach($related as $r)<x-package-card :package="$r"/>@endforeach</div>
        </div>
    </section>
@endif

@include('partials.fr.story-tail')
@endsection
