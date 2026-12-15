{{-- Reviews, in the source's looks ($variant):
     dark (default: photo under a 90% night wash, held still while the page scrolls on desktop), plain (white band,
     same dark cards: About, Blog, Contact, Why Us), light (cream band, white cards: Terms, Privacy, package pages),
     profile (name header over a blue card: Testimonials). $testimonials, $title and $rating are optional.
     $backdrop (About, Why Us, Blog): the dark variant's photo, faint under a 90% white wash.
     $full (Why Us, Blog): the source's larger cards, whole quote, date on the right.
     $peek (home, dark): on phones a looping slider, whole quotes, the next card peeking in (measured on the source). --}}
@php
    $items = $testimonials ?? \App\Models\Testimonial::forPage();
    $variant = $variant ?? 'dark';
    $backdrop = $backdrop ?? false;
    $full = $full ?? false;
    $google = ($site['google_reviews_url'] ?? '') ?: null;
    $peek = $peek ?? false;
    $band = ['dark' => 'bg-brand-night text-white lg:[clip-path:inset(0)]', 'plain' => 'bg-white', 'light' => 'bg-brand-cream', 'profile' => 'bg-white'][$variant];
@endphp
@if($items->isNotEmpty())
    <section class="relative isolate {{ $band }} {{ $backdrop ? 'lg:[clip-path:inset(0)]' : '' }}" aria-labelledby="reviews-title">
        @if($backdrop)
            <x-design-picture name="reviews-bg" sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover object-left-top lg:fixed lg:h-screen"/>
            <div class="absolute inset-0 -z-10 bg-white/90"></div>
        @endif
        @if($variant === 'dark')
            <x-design-picture name="reviews-bg" sizes="100vw" class="absolute inset-0 -z-20 h-full w-full object-cover lg:fixed lg:h-screen"/>
            <div class="absolute inset-x-0 -inset-y-px -z-10 bg-brand-night/90"></div>
        @endif
        <div @class(['container-x', 'py-[65px] md:pb-[100px] md:pt-[110px]' => $full, 'py-[45px] md:py-[90px]' => ! $full, 'max-sm:!pt-[65px]' => $peek])>
            <h2 id="reviews-title" class="ty-reviews-title mx-auto max-w-2xl text-center {{ $variant === 'dark' ? '' : 'text-brand-blue' }}">{{ $title ?? 'What Travelers Are Saying About Our Tours' }}</h2>
            @if(in_array($variant, ['dark', 'plain'], true) && ($site['google_rating_enabled'] ?? '0') === '1')
                @php $line = $rating ?? 'Excellent • '.(($site['google_reviews_count'] ?? '') ?: '586').'+ Reviews on Google'; @endphp
                <p class="ty-reviews-rating {{ $full ? 'mt-10' : 'mt-4' }} flex flex-wrap items-center justify-center gap-2 text-sm"><x-five-stars/>
                    @if($google)<a class="underline" href="{{ $google }}" target="_blank" rel="noopener">{{ $line }}</a>@else{{ $line }}@endif</p>
            @endif
            @if($peek)<div data-loop-carousel="(max-width: 39.99rem)" data-dot-label="review" role="group" aria-label="Reviews"><div class="peek-viewport peek-reviews max-sm:mt-6" data-loop-view>@endif
            <div class="{{ $peek ? 'peek-track sm:mt-8 sm:flex sm:snap-x sm:snap-mandatory sm:gap-5 sm:overflow-x-auto sm:pb-3' : ($full ? 'mt-[30px]' : 'mt-8').' flex snap-x snap-mandatory gap-5 overflow-x-auto pb-3' }} {{ $items->count() < 3 ? 'md:justify-center' : '' }}" @if($peek) data-loop-track @endif @if($items->count() > 3) data-carousel="all" {{ $variant === 'dark' ? 'data-carousel-light' : '' }} @endif>
                @foreach($items as $r)
                    @if($variant === 'profile')
                        <figure class="flex w-[85%] shrink-0 snap-start flex-col overflow-hidden rounded-xl bg-brand-slate text-center text-white shadow-lg sm:w-[45%] lg:w-[31.8%]">
                            <figcaption class="flex items-center gap-3 bg-brand-blue px-5 py-4 text-left">
                                @if($r->photo)<x-picture :path="$r->photo" alt="" sizes="3rem" class="size-12 rounded-full border-2 border-white object-cover"/>@endif
                                <span class="ty-review-name font-bold">{{ $r->name }}</span>
                                <span class="ml-auto font-serif text-6xl leading-none text-white/30" aria-hidden="true">&rdquo;</span>
                            </figcaption>
                            <x-review-text :text="$r->quote" bp="all" :limit="400" class="flex-1 px-6 pt-6 text-sm leading-relaxed"/>
                            <span class="mt-4 flex justify-center"><x-five-stars/></span>
                            <p class="flex items-center justify-center gap-2 pt-3 pb-5 text-sm"><x-design-picture name="google-g" class="size-4" alt=""/>@if($google)<a class="underline" href="{{ $google }}" target="_blank" rel="noopener">See it on Google</a>@else Google review @endif</p>
                        </figure>
                    @elseif($variant === 'light')
                        <figure class="relative flex w-[85%] shrink-0 snap-start flex-col items-center rounded-lg bg-white p-6 text-center shadow-md sm:w-[45%] lg:w-[31.8%]">
                            <span class="absolute top-2 right-4 font-serif text-6xl leading-none text-star" aria-hidden="true">&rdquo;</span>
                            @if($r->photo)<x-picture :path="$r->photo" alt="" sizes="4rem" class="size-16 rounded-full object-cover"/>@endif
                            <figcaption class="mt-3"><span class="ty-review-name block font-bold text-brand-blue">{{ $r->name }}</span>@if($r->source)<span class="block text-xs text-ink-soft">{{ $r->source }}</span>@endif</figcaption>
                            <x-review-text :text="$r->quote" bp="all" :limit="400" class="mt-4 flex-1 text-sm leading-relaxed text-ink-soft"/>
                            <p class="mt-4 flex items-center gap-2 text-sm text-brand-link"><x-design-picture name="google-g" class="size-4" alt=""/>@if($google)<a class="underline" href="{{ $google }}" target="_blank" rel="noopener">See it on Google</a>@else Google review @endif</p>
                        </figure>
                    @elseif($full)
                        {{-- The source writes "Month YYYY" after the place: split it off to the right --}}
                        @php [$place, $date] = array_pad(explode(' · ', (string) $r->source, 2), 2, null); @endphp
                        <figure class="flex w-full shrink-0 snap-start flex-col rounded-lg border border-white/10 bg-brand-review px-5 pt-5 pb-9 text-white shadow-md sm:w-[45%] lg:w-[31.8%]">
                            <div class="flex items-start justify-between"><span class="h-[4.5rem] font-serif text-[6rem] font-bold leading-none text-white/35" aria-hidden="true">&rdquo;</span><x-design-picture name="google-g" class="size-10" alt=""/></div>
                            <x-five-stars class="mt-[15px]"/>
                            <blockquote class="font-tight mt-[30px] flex-1 text-[15px] italic leading-[22.5px]">&ldquo;{{ $r->quote }}&rdquo;</blockquote>
                            <figcaption class="mt-[15px] flex items-center gap-4 border-t border-white/40 pt-[18px]">
                                @if($r->photo)<x-picture :path="$r->photo" alt="" sizes="2.5rem" class="ml-[5px] size-9 shrink-0 rounded-full border-[3px] border-brand-charcoal object-cover"/>@endif
                                <span class="min-w-0 flex-1"><span class="block text-base font-medium leading-4">{{ $r->name }}</span>
                                    <span class="font-tight mt-1 flex justify-between gap-3 text-sm font-light leading-[14px] text-white/95"><span>{{ $place }}</span>@if($date)<span class="pr-5">{{ $date }}</span>@endif</span></span>
                            </figcaption>
                        </figure>
                    @else
                        @php [$place, $date] = array_pad(explode(' · ', (string) $r->source, 2), 2, null); @endphp
                        <figure class="flex shrink-0 snap-start flex-col rounded-lg border border-white/10 bg-brand-night p-6 text-white shadow-md sm:w-[45%] lg:w-[31.8%] {{ $peek ? 'max-sm:border-white/15 max-sm:bg-brand-night/15 max-sm:px-2.5 max-sm:pb-10 max-sm:pt-5' : 'w-[85%]' }}">
                            <div class="flex items-start justify-between"><span class="font-serif text-6xl leading-none text-white/30 {{ $peek ? 'max-sm:h-[50px] max-sm:text-[6rem] max-sm:font-bold max-sm:text-brand-red/50' : '' }}" aria-hidden="true">@if($peek)<span class="sm:hidden">&rdquo;</span><span class="max-sm:hidden">&ldquo;</span>@else&ldquo;@endif</span><x-design-picture name="google-g" :class="$peek ? 'size-7 max-sm:hidden' : 'size-7'" alt=""/></div>
                            @if($peek)<div class="mt-[31px] flex items-center gap-2.5 sm:hidden"><x-design-picture name="google-g" class="size-[30px]" alt=""/><x-five-stars/></div>@endif
                            <x-five-stars :class="$peek ? 'max-sm:!hidden' : ''"/>
                            @if($peek)<blockquote class="ty-review-quote mt-6 flex-1 italic text-white/90 sm:hidden">&ldquo;{{ $r->quote }}&rdquo;</blockquote>@endif
                            <x-review-text :text="$r->quote" bp="all" :limit="260" :class="'mt-3 flex-1 text-sm italic leading-relaxed text-white/90'.($peek ? ' max-sm:hidden' : '')"/>
                            <figcaption class="mt-5 flex items-center gap-3 border-t border-white/15 pt-4 {{ $peek ? 'max-sm:mt-[30px] max-sm:border-white/40 max-sm:px-2.5' : '' }}">
                                @if($r->photo)<x-picture :path="$r->photo" alt="" sizes="3rem" :class="'size-11 rounded-full object-cover'.($peek ? ' max-sm:hidden' : '')"/>@endif
                                <span><span class="ty-review-name block font-bold">{{ $r->name }}</span>@if($r->source)<span class="block text-xs text-white/70 {{ $peek ? 'max-sm:hidden' : '' }}">{{ $r->source }}</span>
                                    @if($peek)<span class="block text-[13px] text-white/90 sm:hidden">{{ $place }}</span><span class="mt-7 block text-[13px] text-white/90 sm:hidden">{{ $date }}</span>@endif @endif</span>
                            </figcaption>
                        </figure>
                    @endif
                @endforeach
            </div>
            @if($peek)</div><div class="peek-dots peek-reviews" data-dots></div></div>@endif
        </div>
    </section>
@endif
