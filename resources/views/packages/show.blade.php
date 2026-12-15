@extends('layouts.app')
@section('flush_footer', '1')
@section('solid_header', '1')

{{-- Package page of gofrancetours.com: survey hero, duration / price / people band, the five itinerary tabs, enquiry form. --}}
@section('content')
@php
    $p = $package;
    $highlights = $p->highlightItems();
    $tabs = array_filter(['itinerary' => $p->itinerary ? 'Itinerary Details' : null, 'highlights' => $highlights ? 'Tour Highlights' : null,
        'overnights' => $p->overnights ? 'Overnights' : null, 'includes' => $p->inclusions ? 'Package Includes' : null, 'map' => $p->map_image ? 'Map' : null]);
    $icon = fn (string $f) => asset("images/france/{$f}").'?v='.@filemtime(public_path("images/france/{$f}"));
    $facts = array_values(array_filter([
        ['pkg-duration.webp', 'Duration', ($p->nights + 1).' Days / '.$p->nights.' Nights'],
        ['pkg-price.webp', 'Price', $p->price_from ? '$'.number_format($p->price_from) : 'On request'],
        $p->booked_total ? ['pkg-booked.webp', 'People Going', $p->booked_total.' Booked'] : null,
    ]));
@endphp
<section class="relative isolate overflow-hidden bg-brand-navy-dark text-white">
    <div class="absolute inset-0 -z-10">
        <x-picture :path="$p->coverPath()" alt="" sizes="100vw" :priority="true" class="h-full w-full object-cover"/>
        <div class="absolute inset-0 bg-brand-navy-dark/60"></div>
    </div>
    <div class="container-x flex flex-col items-center pb-12 pt-11 text-center lg:pb-[5.625rem] lg:pt-[5.625rem]">
        <svg class="size-[2.375rem] text-brand-gold" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 0a9 9 0 0 0-9 9c0 6.300 7.600 14.200 8.300 14.800a1 1 0 0 0 1.400 0C13.400 23.200 21 15.300 21 9a9 9 0 0 0-9-9Zm0 12.500a3.500 3.500 0 1 1 0-7 3.500 3.500 0 0 1 0 7Z"/></svg>
        <h1 class="ty-pkg-title mt-5 max-w-[39.75rem]">{{ $p->title }}</h1>
        <p class="ty-pkg-summary mt-5 max-w-[39.75rem] capitalize">{{ $p->summary }}</p>
        <div class="mt-9 w-full max-w-[39.75rem] text-left text-ink"><x-hero-survey/></div>
        <div class="mt-5 w-full">@include('partials.fr.badges')</div>
    </div>
</section>

{{-- Tablets and up: three columns with slanted rules. Phones: the source shows one fact at a time on blue. --}}
<section class="bg-brand-blue text-center text-white md:bg-brand-olive" aria-label="Trip facts"
         x-data="{ fact: 0, timer: null }" x-init="if (window.matchMedia('(max-width: 767px) and (prefers-reduced-motion: no-preference)').matches) timer = setInterval(() => fact = (fact + 1) % {{ count($facts) }}, 4000)">
    <dl class="container-x py-7 md:flex md:min-h-[12.8125rem] md:items-center md:justify-center md:gap-3.5 md:py-[1.5625rem]">
        @foreach($facts as [$image, $label, $value])
            <div class="{{ $label === 'Price' ? 'md:flex-[2]' : 'md:flex-[3]' }} {{ $loop->first ? '' : 'md:relative md:ml-[7.1875rem]' }}" :class="fact === {{ $loop->index }} || 'max-md:hidden'">
                <dt>
                    @if(! $loop->first)<svg class="absolute -left-[7.1875rem] top-1/2 h-[9.6875rem] w-[6.3125rem] -translate-y-1/2 max-md:hidden" viewBox="0 0 101 155" fill="none" stroke="currentColor" stroke-dasharray="2 2" aria-hidden="true"><path d="M0 155 90 0M11 155 101 0"/></svg>@endif
                    <img src="{{ $icon($image) }}" alt="" width="64" height="64" class="mx-auto size-16">
                    <span class="ty-fact-label mt-5 block uppercase md:mt-[1.1875rem]">{{ $label }}</span>
                </dt>
                <dd class="ty-fact-value">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
    <div class="flex justify-center gap-3 pb-6 md:hidden">
        @foreach($facts as [, $label])
            <button type="button" class="flex h-6 w-10 items-center" aria-label="Show {{ strtolower($label) }}" @click="clearInterval(timer); fact = {{ $loop->index }}">
                <span class="h-1 w-full" :class="fact === {{ $loop->index }} ? 'bg-brand-red' : 'bg-white/30'"></span></button>
        @endforeach
    </div>
</section>

@if($tabs)
<section aria-labelledby="itinerary-title" x-data="{ tab: '{{ array_key_first($tabs) }}' }">
    <div class="container-x pb-10 pt-10 md:pt-[3.75rem]">
        <h2 id="itinerary-title" class="ty-itin-title text-center uppercase text-brand-blue"><span class="ty-itin-sub block">Package</span> Itinerary</h2>

        {{-- One set of buttons and panels: a tab bar from tablets up (buttons ordered first), an accordion on phones. --}}
        <div class="mt-16 flex flex-col gap-y-6 md:mt-[6.875rem] md:flex-row md:flex-wrap md:gap-x-[5px] md:gap-y-0">
            @foreach($tabs as $key => $label)
                <button type="button" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}"
                        class="ty-tab relative px-[2.1875rem] py-[0.9375rem] uppercase text-white transition-colors after:absolute after:left-1/2 after:top-full after:-translate-x-1/2 after:border-x-[15px] after:border-t-[16px] after:border-x-transparent after:border-t-brand-red md:order-1 md:flex-auto"
                        @click="tab = '{{ $key }}'" :class="tab === '{{ $key }}' ? 'bg-brand-red' : 'bg-brand-blue after:hidden'"
                        :aria-expanded="(tab === '{{ $key }}').toString()">{{ $label }}</button>

                <div id="panel-{{ $key }}" role="region" aria-labelledby="tab-{{ $key }}" x-show="tab === '{{ $key }}'" @if(! $loop->first) x-cloak @endif
                     class="pt-4 md:order-2 md:w-full {{ $key === 'map' ? 'md:pb-[3.125rem] md:pt-[3.75rem]' : 'md:pb-5 md:pt-[4.375rem]' }}">
                @if($key === 'itinerary')
                    <h3 class="ty-pkg-tabhead text-brand-blue max-md:pl-8">Itinerary Details</h3>
                    <ol class="relative mt-6 before:absolute before:bottom-0 before:left-[4.75rem] before:top-0 before:w-0.5 before:bg-brand-navy-dark md:mt-[3.125rem] md:before:left-[6.0625rem]">
                        @foreach($p->itinerary as $day)
                            @php $photo = array_values(array_filter($day['images'] ?? []))[0] ?? null; @endphp
                            <li class="relative grid grid-cols-[3.9375rem_2.0625rem_minmax(0,1fr)] content-start py-2.5 md:min-h-[24.375rem] md:grid-cols-[4.5625rem_4.75rem_minmax(0,1fr)]">
                                <p class="ty-day-num pt-2 text-center md:pt-10">Day {{ $loop->iteration }}</p>
                                <span class="mt-4 h-0.5 w-7 bg-brand-red md:mt-[3.125rem] md:w-[4.125rem]" aria-hidden="true"></span>
                                <div class="flex flex-col items-start xl:flex-row">
                                    @if($photo)<x-picture :path="$photo" alt="" sizes="(min-width: 1024px) 37rem, 75vw" class="h-[12.5rem] w-full shrink-0 object-cover object-right md:h-[23.125rem] md:max-w-[36.875rem]"/>@endif
                                    <div class="w-full min-w-0 pt-8 md:pb-6 xl:flex-1 xl:pb-0 xl:pt-0 {{ $photo ? 'xl:pl-10' : '' }}">
                                        <h4 class="ty-day-title uppercase text-brand-ink-blue">{{ $day['title'] ?? '' }}</h4>
                                        <div class="ty-day-text mt-5 space-y-3.5">
                                            @foreach(preg_split('/\R{2,}/', trim((string) ($day['body'] ?? ''))) as $para)<p>{!! nl2br(e($para)) !!}</p>@endforeach
                                        </div>
                                        <span class="mt-8 block h-0.5 w-1/2 bg-brand-red md:hidden" aria-hidden="true"></span>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @elseif($key === 'highlights')
                    <h3 class="ty-pkg-tabhead text-brand-blue">Tour Highlights</h3>
                    <ul class="relative mt-6 before:absolute before:bottom-0 before:left-[0.5rem] before:top-0 before:w-0.5 before:bg-brand-navy-dark md:mt-[4.6875rem] md:before:left-[1.5625rem]" x-data="{ open: 0 }">
                        @foreach($highlights as $h)
                            <li class="relative mb-[1.125rem] rounded-[15px] border-t border-brand-rule pt-5 md:pt-[1.9375rem]">
                                <span class="absolute left-[0.5625rem] top-0 size-3 -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-navy-dark md:left-[1.625rem]" aria-hidden="true"></span>
                                <h4><button type="button" class="ty-pkg-acc w-full py-2.5 pl-8 text-left uppercase text-brand-blue md:pl-[4.375rem]"
                                            @click="open = open === {{ $loop->index }} ? null : {{ $loop->index }}" :aria-expanded="(open === {{ $loop->index }}).toString()">{{ $h['title'] }}</button></h4>
                                <div x-show="open === {{ $loop->index }}" @if(! $loop->first) x-cloak @endif class="grid gap-x-[1.875rem] gap-y-5 py-2.5 pl-8 md:pl-[3.4375rem] lg:grid-cols-[minmax(0,1fr)_30.625rem]">
                                    <ul class="ty-pkg-ticks py-5 md:pl-[1.5625rem]">
                                        @foreach(array_filter(array_map('trim', preg_split('/\R+/', $h['text']))) as $line)<li class="pkg-tick mb-3">{{ $line }}</li>@endforeach
                                    </ul>
                                    <div class="space-y-5">
                                        @foreach(array_filter([$h['image'], $h['image2']]) as $img)<x-picture :path="$img" alt="" sizes="(min-width: 1024px) 31rem, 85vw" class="h-[12.5rem] w-full object-cover"/>@endforeach
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @elseif($key === 'map')
                    <x-picture :path="$p->map_image" :alt="'Route map: '.$p->title" sizes="(min-width: 800px) 48rem, 95vw" class="mx-auto h-auto w-full max-w-[47.8125rem]"/>
                @else
                    <h3 class="ty-pkg-tabhead text-brand-blue">{{ $key === 'overnights' ? 'Accommodations' : 'Package Includes' }}</h3>
                    {{-- Ruled box with the source's line and two dots down its left side --}}
                    <div class="relative mt-6 py-7 md:mt-[2.3125rem]">
                        <span class="absolute bottom-0 left-[0.5rem] top-0 w-0.5 bg-brand-navy-dark md:left-[1.5625rem]" aria-hidden="true"></span>
                        <div class="relative border-y border-brand-ink-blue py-5 pl-8 md:pl-[3.75rem]">
                            <span class="absolute left-[0.5625rem] top-0 size-3 -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-navy-dark md:left-[1.625rem]" aria-hidden="true"></span>
                            <span class="absolute bottom-0 left-[0.5625rem] size-3 -translate-x-1/2 translate-y-1/2 rounded-full bg-brand-navy-dark md:left-[1.625rem]" aria-hidden="true"></span>
                            @if($key === 'overnights')
                                <ul class="ty-pkg-overnights text-brand-slate">
                                    @foreach($p->overnights as $o)<li class="pkg-tick mb-[5px]">{{ is_array($o) ? ($o['place'] ?? '') : $o }}</li>@endforeach
                                </ul>
                                @if($p->overnight_note)<p class="ty-pkg-overnights mt-11 text-brand-slate">{{ $p->overnight_note }}</p>@endif
                            @else
                                <ul class="ty-pkg-includes text-brand-slate">
                                    @foreach($p->inclusions as $line)
                                        @if(str_ends_with(trim($line), ':'))<li class="ty-pkg-includes-head mb-3.5 mt-[1.875rem] first:mt-0">{{ $line }}</li>
                                        @else<li class="pkg-tick mb-[5px]">{{ $line }}</li>@endif
                                    @endforeach
                                </ul>
                                @if($p->exclusions)
                                    <h4 class="ty-pkg-includes ty-pkg-includes-head mt-[1.875rem] text-brand-slate">Not included:</h4>
                                    <ul class="ty-pkg-includes mt-3.5 list-disc pl-5 text-brand-slate">@foreach($p->exclusions as $line)<li>{{ $line }}</li>@endforeach</ul>
                                @endif
                            @endif
                        </div>
                    </div>
                @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="bg-brand-blue py-[3.75rem] lg:py-[7.5rem]" aria-labelledby="enquire-title">
    <div class="container-x">
        <div class="mx-auto max-w-5xl bg-white px-5 py-9 sm:p-10 lg:p-14">
            <h2 id="enquire-title" class="ty-enquire-title text-center uppercase text-brand-blue">Enquire Now</h2>
            <p class="ty-enquire-lead mb-9 text-center text-ink-soft">Check availability and start your booking…</p>
            <x-enquiry-form form-id="package-enquiry" form-name="package_quote" :package="$p" :extras="true" submit-label="Submit Enquiry"/>
        </div>
    </div>
</section>

@if($p->faqs->isNotEmpty())@include('partials.fr.faqs', ['faqs' => $p->faqs, 'title' => 'Questions about this trip'])@endif

@include('partials.fr.story-tail', ['reviews' => 'light', 'peek' => true])   {{-- phones: reviews and booking cards are looping sliders, the next card peeking in --}}
@endsection
