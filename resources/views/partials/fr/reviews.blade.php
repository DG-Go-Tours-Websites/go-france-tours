{{-- Reviews, in the source's looks ($variant):
     dark (default: photo under a 90% night wash, held still while the page scrolls on desktop), plain (white band,
     same dark cards: About, Blog, Contact, Why Us), light (cream band, white cards: Terms, Privacy, package pages),
     profile (name header over a blue card: Testimonials). $testimonials, $title and $rating are optional.
     $backdrop (About, Why Us, Blog): the dark variant's photo, faint under a 90% white wash.
     $full (Why Us, Blog): the source's larger cards, whole quote, date on the right.
     $peek (home, Coach Tours, Why Us, package pages): on phones a looping slider, whole quotes (measured on the source). The next card
     peeks in, except with $full (Why Us), which shows one card at a time. --}}
@php
    $items = $testimonials ?? \App\Models\Testimonial::forPage();
    $variant = $variant ?? 'dark';
    $backdrop = $backdrop ?? false;
    $full = $full ?? false;
    $google = ($site['google_reviews_url'] ?? '') ?: null;
    $peek = $peek ?? false;
    $legal = $legal ?? false;   // Terms and Privacy: the source's white cards with round photo, a slider on phones
    $one = $one ?? false;   // Contact: one card at a time on phones, as the source, with the faint photo only on phones
    $peekClass = $legal ? 'peek-legal' : (($full || $one) ? 'peek-one' : 'peek-reviews'.($variant === 'light' ? ' peek-lightcards' : ''));   // light cards (package pages): blue bars on the cream band
    $slide = $peek || $legal;
    $band = ['dark' => 'bg-brand-night text-white lg:[clip-path:inset(0)]', 'plain' => 'bg-white', 'light' => 'bg-brand-cream', 'profile' => 'bg-white'][$variant];
@endphp
@if($items->isNotEmpty())
    <section class="relative isolate {{ $band }} {{ $backdrop ? 'lg:[clip-path:inset(0)]' : '' }}" aria-labelledby="reviews-title">
        @if($backdrop)
            <x-design-picture name="reviews-bg" sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover object-left-top lg:fixed lg:h-screen"/>
            <div class="absolute inset-0 -z-10 bg-white/90"></div>
        @endif
        @if(! empty($phoneBackdrop))
            <div class="sm:hidden" aria-hidden="true"><x-design-picture name="reviews-bg" sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover object-left-top"/><div class="absolute inset-0 -z-10 bg-white/90"></div></div>
        @endif
        @if($variant === 'dark')
            <x-design-picture name="reviews-bg" sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover lg:fixed lg:h-screen"/>
            <div class="absolute inset-x-0 -inset-y-px -z-10 bg-brand-night/90"></div>
        @endif
        <div @class(['container-x', 'py-[65px] md:pb-[100px] md:pt-[110px]' => $full, 'py-[45px] md:py-[90px]' => ! $full && ! $legal, 'py-[50px] md:pb-[100px] md:pt-[110px] md:!max-w-[calc(1290px+3rem)]' => $legal, 'max-sm:!pt-[65px]' => $peek && $variant !== 'light', 'max-sm:!pb-[65px]' => $one])>
            <h2 id="reviews-title" class="{{ $legal ? 'ty-legal-reviews-title' : 'ty-reviews-title' }} mx-auto max-w-2xl text-center {{ $variant === 'dark' ? '' : 'text-brand-blue' }}">{{ $title ?? 'What Travelers Are Saying About Our Tours' }}</h2>
            @if(in_array($variant, ['dark', 'plain'], true) && ($site['google_rating_enabled'] ?? '0') === '1')
                @php $line = $rating ?? 'Excellent • '.(($site['google_reviews_count'] ?? '') ?: '586').'+ Reviews on Google'; @endphp
                <p class="ty-reviews-rating {{ $full ? 'mt-10' : 'mt-4' }} {{ $one ? 'max-sm:mt-10' : '' }} flex flex-wrap items-center justify-center gap-2 text-sm"><x-five-stars/>
                    @if($google)<a class="underline" href="{{ $google }}" target="_blank" rel="noopener">{{ $line }}</a>@else{{ $line }}@endif</p>
            @endif
            @if($slide)<div data-loop-carousel="(max-width: 39.99rem)" data-dot-label="review" role="group" aria-label="Reviews"><div class="peek-viewport {{ $peekClass }} {{ $legal ? 'max-sm:mt-10' : (($full || $one) ? 'max-sm:mt-[30px]' : 'max-sm:mt-6') }}" data-loop-view>@endif
            <div class="{{ $legal ? 'peek-track sm:grid sm:grid-cols-1 sm:gap-5 sm:mt-10 lg:mx-[10px] lg:grid-cols-3' : '' }} {{ $legal ? '' : ($peek ? 'peek-track '.($full ? 'sm:mt-[30px]' : 'sm:mt-8').' sm:flex sm:snap-x sm:snap-mandatory sm:gap-5 sm:overflow-x-auto sm:pb-3' : ($full ? 'mt-[30px]' : 'mt-8').' flex snap-x snap-mandatory gap-5 overflow-x-auto pb-3') }} {{ $items->count() < 3 && ! $legal ? 'md:justify-center' : '' }}" @if($slide) data-loop-track @endif @if($items->count() > 3) data-carousel="all" {{ $variant === 'dark' ? 'data-carousel-light' : '' }} @endif>
                @foreach($items as $r)
                    @if($variant === 'profile')
                        <figure class="flex w-[85%] shrink-0 snap-start flex-col overflow-hidden rounded-xl bg-brand-slate text-center text-white shadow-lg sm:w-[45%] lg:w-[31.8%]">
                            <figcaption class="flex items-center gap-3 bg-brand-blue px-5 py-4 text-left">
                                @if($r->photo)<x-picture :path="$r->photo" alt="" sizes="3rem" class="size-12 rounded-full border-2 border-white object-cover"/>@endif
                                <span class="ty-review-name font-bold">{{ $r->name }}</span>
                                <span class="ml-auto font-serif text-6xl leading-none text-white/30" aria-hidden="true">&rdquo;</span>
                            </figcaption>
                            <x-review-text :text="$r->quote" class="flex-1 px-6 pt-6 text-sm leading-relaxed"/>
                            <span class="mt-4 flex justify-center"><x-five-stars/></span>
                            <p class="flex items-center justify-center gap-2 pt-3 pb-5 text-sm"><x-design-picture name="google-g" class="size-4" alt=""/>@if($google)<a class="underline" href="{{ $google }}" target="_blank" rel="noopener">See it on Google</a>@else Google review @endif</p>
                        </figure>
                    @elseif($legal)
                        @php [$place] = array_pad(explode(' · ', (string) $r->source, 1), 1, null); @endphp
                        <figure class="relative flex flex-col items-center rounded-[15px] bg-white px-[30px] pb-[30px] pt-[30px] text-center shadow-[0_0_10px_rgb(0_0_0/.24)] max-lg:shrink-0 sm:mx-auto sm:w-full sm:max-w-[410px] lg:max-w-none lg:px-[45px] lg:pb-[45px] lg:pt-[45px]">
                            <span class="absolute right-[35px] top-[22px] font-serif text-[5rem] font-bold leading-[1] text-brand-dot-active lg:right-[25px] lg:top-5" aria-hidden="true">&rdquo;</span>
                            @if($r->photo)<x-picture :path="$r->photo" alt="" sizes="6.25rem" class="size-[55px] rounded-full object-cover lg:size-[100px]"/>@endif
                            <figcaption class="mt-[15px]"><span class="block font-sans text-lg font-medium leading-[1.2] text-brand-blue lg:text-brand-clay">{{ $r->name }}</span>@if($r->source)<span class="mt-9 block text-xs leading-[1.2] text-brand-blue">{{ $r->source }}</span>@endif</figcaption>
                            <blockquote class="mt-[30px] flex-1 text-[15px] leading-[22.5px] text-brand-slate-text lg:text-brand-olive">{{ $r->quote }}</blockquote>
                            <p class="mt-[15px] flex items-center justify-center gap-2.5 text-xs leading-6 text-[#4285f4]"><x-design-picture name="google-g" class="size-[15px]" alt=""/>@if($google)<a href="{{ $google }}" target="_blank" rel="noopener">See it on Google</a>@else See it on Google @endif</p>
                        </figure>
                    @elseif($variant === 'light')
                        <figure class="relative flex {{ $peek ? '' : 'w-[85%]' }} shrink-0 snap-start flex-col items-center rounded-lg bg-white p-6 text-center shadow-md sm:w-[45%] lg:w-[31.8%]">
                            <span class="absolute top-2 right-4 font-serif text-6xl leading-none text-star" aria-hidden="true">&rdquo;</span>
                            @if($r->photo)<x-picture :path="$r->photo" alt="" sizes="4rem" class="size-16 rounded-full object-cover"/>@endif
                            <figcaption class="mt-3"><span class="ty-review-name block font-bold text-brand-blue">{{ $r->name }}</span>@if($r->source)<span class="block text-xs text-ink-soft">{{ $r->source }}</span>@endif</figcaption>
                            <x-review-text :text="$r->quote" class="mt-4 flex-1 text-sm leading-relaxed text-ink-soft"/>
                            <p class="mt-4 flex items-center gap-2 text-sm text-brand-link"><x-design-picture name="google-g" class="size-4" alt=""/>@if($google)<a class="underline" href="{{ $google }}" target="_blank" rel="noopener">See it on Google</a>@else Google review @endif</p>
                        </figure>
                    @elseif($full)
                        {{-- The source writes "Month YYYY" after the place: split it off to the right --}}
                        @php [$place, $date] = array_pad(explode(' · ', (string) $r->source, 2), 2, null); @endphp
                        <figure class="flex w-full shrink-0 snap-start flex-col rounded-lg border border-white/10 bg-brand-review px-5 pt-5 pb-9 text-white shadow-md sm:w-[45%] lg:w-[31.8%]">
                            <div class="flex items-start justify-between"><span class="h-[4.5rem] font-serif text-[6rem] font-bold leading-none text-white/35 {{ $peek ? 'max-sm:text-brand-star-yellow' : '' }}" aria-hidden="true">&rdquo;</span><x-design-picture name="google-g" :class="$peek ? 'size-10 max-sm:hidden' : 'size-10'" alt=""/></div>
                            @if($peek)<div class="mt-[15px] flex items-center gap-2.5 sm:hidden"><x-design-picture name="google-g" class="size-[30px]" alt=""/><x-five-stars/></div>@endif
                            <x-five-stars :class="$peek ? 'mt-[15px] max-sm:!hidden' : 'mt-[15px]'"/>
                            <blockquote class="font-tight mt-[30px] flex-1 text-[15px] italic leading-[22.5px]">&ldquo;{{ $r->quote }}&rdquo;</blockquote>
                            <figcaption class="mt-[15px] flex items-center gap-4 border-t border-white/40 pt-[18px]">
                                @if($r->photo)<x-picture :path="$r->photo" alt="" sizes="2.5rem" :class="'ml-[5px] size-9 shrink-0 rounded-full border-[3px] border-brand-charcoal object-cover'.($peek ? ' max-sm:hidden' : '')"/>@endif
                                <span class="min-w-0 flex-1 {{ $peek ? 'max-sm:px-2.5' : '' }}"><span class="block text-base font-medium leading-4">{{ $r->name }}</span>
                                    <span class="font-tight mt-1 flex justify-between gap-3 text-sm font-light leading-[14px] text-white/95 {{ $peek ? 'max-sm:flex-col max-sm:justify-start max-sm:gap-[30px]' : '' }}"><span>{{ $place }}</span>@if($date)<span class="pr-5">{{ $date }}</span>@endif</span></span>
                            </figcaption>
                        </figure>
                    @else
                        @php [$place, $date] = array_pad(explode(' · ', (string) $r->source, 2), 2, null); @endphp
                        <figure class="flex shrink-0 snap-start flex-col rounded-lg border border-white/10 bg-brand-night p-6 text-white shadow-md sm:w-[45%] lg:w-[31.8%] {{ $peek ? 'max-sm:border-white/15 max-sm:bg-brand-night/15 max-sm:px-2.5 max-sm:pb-10 max-sm:pt-5' : 'w-[85%]' }} {{ $one ? 'max-sm:!border-white/10 max-sm:!bg-brand-review' : '' }}">
                            <div class="flex items-start justify-between"><span class="font-serif text-6xl leading-none text-white/30 {{ $peek ? 'max-sm:h-[50px] max-sm:text-[6rem] max-sm:font-bold '.($one ? 'max-sm:text-brand-star-yellow' : 'max-sm:text-brand-red/50') : '' }}" aria-hidden="true">@if($peek)<span class="sm:hidden">&rdquo;</span><span class="max-sm:hidden">&ldquo;</span>@else&ldquo;@endif</span><x-design-picture name="google-g" :class="$peek ? 'size-7 max-sm:hidden' : 'size-7'" alt=""/></div>
                            @if($peek)<div class="mt-[31px] flex items-center gap-2.5 sm:hidden"><x-design-picture name="google-g" class="size-[30px]" alt=""/><x-five-stars/></div>@endif
                            <x-five-stars :class="$peek ? 'max-sm:!hidden' : ''"/>
                            @if($peek)<blockquote class="ty-review-quote mt-6 flex-1 italic text-white/90 sm:hidden">&ldquo;{{ $r->quote }}&rdquo;</blockquote>@endif
                            <x-review-text :text="$r->quote" :class="'mt-3 flex-1 text-sm italic leading-relaxed text-white/90'.($peek ? ' max-sm:hidden' : '')"/>
                            <figcaption class="mt-5 flex items-center gap-3 border-t border-white/15 pt-4 {{ $peek ? 'max-sm:mt-[30px] max-sm:border-white/40 max-sm:px-2.5' : '' }}">
                                @if($r->photo)<x-picture :path="$r->photo" alt="" sizes="3rem" :class="'size-11 rounded-full object-cover'.($peek ? ' max-sm:hidden' : '')"/>@endif
                                <span><span class="ty-review-name block font-bold">{{ $r->name }}</span>@if($r->source)<span class="block text-xs text-white/70 {{ $peek ? 'max-sm:hidden' : '' }}">{{ $r->source }}</span>
                                    @if($peek)<span class="block text-[13px] text-white/90 sm:hidden">{{ $place }}</span><span class="mt-7 block text-[13px] text-white/90 sm:hidden">{{ $date }}</span>@endif @endif</span>
                            </figcaption>
                        </figure>
                    @endif
                @endforeach
            </div>
            @if($slide)</div><div class="peek-dots {{ $peekClass }}" data-dots></div></div>@endif
        </div>
    </section>
@endif
