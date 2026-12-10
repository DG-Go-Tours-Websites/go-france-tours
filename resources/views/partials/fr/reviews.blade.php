{{-- Dark review band. $testimonials, $title and $rating are optional. --}}
@php $items = $testimonials ?? \App\Models\Testimonial::forPage(); @endphp
@if($items->isNotEmpty())
    <section class="bg-brand-navy-dark text-white" aria-labelledby="reviews-title">
        <div class="container-x py-14 lg:py-20">
            <h2 id="reviews-title" class="ty-reviews-title mx-auto max-w-2xl text-center">{{ $title ?? 'What Travelers Are Saying About Our Tours' }}</h2>
            @if(($site['google_rating_enabled'] ?? '0') === '1')
                @php $line = $rating ?? 'Excellent • '.(($site['google_reviews_count'] ?? '') ?: '586').'+ Reviews on Google'; @endphp
                <p class="ty-reviews-rating mt-4 flex flex-wrap items-center justify-center gap-2 text-sm"><x-five-stars/>
                    @if(! empty($site['google_reviews_url']))<a class="underline" href="{{ $site['google_reviews_url'] }}" target="_blank" rel="noopener">{{ $line }}</a>@else{{ $line }}@endif</p>
            @endif
            <div class="mt-8 flex snap-x snap-mandatory gap-5 overflow-x-auto pb-2 {{ $items->count() < 3 ? 'md:justify-center' : '' }}" data-carousel="all" data-carousel-light>
                @foreach($items as $r)
                    <figure class="flex w-[85%] shrink-0 snap-start flex-col rounded bg-brand-night p-6 sm:w-[45%] lg:w-[31.8%]">
                        <div class="flex items-start justify-between"><span class="font-serif text-6xl leading-none text-white/30" aria-hidden="true">&ldquo;</span><x-design-picture name="google-g" class="size-7" alt=""/></div>
                        <x-five-stars/>
                        <x-review-text :text="$r->quote" bp="all" :limit="260" class="mt-3 flex-1 text-sm italic leading-relaxed text-white/90"/>
                        <figcaption class="mt-5 flex items-center gap-3 border-t border-white/15 pt-4">
                            @if($r->photo)<x-picture :path="$r->photo" alt="" sizes="3rem" class="size-11 rounded-full object-cover"/>@endif
                            <span><span class="ty-review-name block font-bold">{{ $r->name }}</span>@if($r->source)<span class="block text-xs text-white/70">{{ $r->source }}</span>@endif</span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
@endif
