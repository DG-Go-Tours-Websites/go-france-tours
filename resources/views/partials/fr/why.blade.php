<section class="grid bg-brand-blue text-white lg:grid-cols-2" aria-labelledby="why-title">
    <div class="mobile-center relative isolate px-[15px] pb-[60px] pt-[60px] sm:px-12 sm:py-14 lg:py-20 lg:pl-[max(3rem,calc((100vw-1390px)/2))]">
        {{-- phones: the source's skyline, barely visible along the bottom --}}
        <img src="{{ asset('images/france/why-pattern.webp') }}" alt="" loading="lazy" class="pointer-events-none absolute inset-x-0 bottom-0 -z-10 w-full opacity-[0.06] sm:hidden">
        <h2 id="why-title" class="ty-why-title max-w-sm max-sm:mx-auto max-sm:max-w-none max-sm:border-b max-sm:border-white/60 max-sm:pb-[50px] max-sm:text-center">Why Choose Go France Tours?</h2>
        <ul class="mt-10 grid gap-x-8 gap-y-9 max-sm:mt-[45px] max-sm:gap-y-10 max-sm:px-2.5 max-sm:text-left sm:grid-cols-2">
            @foreach([['drink-glass', 'Curated Journeys', 'Carefully crafted tours across France.'], ['decision-making', 'Local Insights', 'Authentic experiences led by experts.'],
                ['map1', 'Tailored For You', 'Trips designed around your style.'], ['Money', 'Value For All Budgets', 'Options for every price range.'],
                ['degree-image', 'Hassle-Free Travel', 'We handle all the details.'], ['support', '24/7 Support', 'Help whenever you need it.']] as [$icon, $t, $x])
                <li><x-why-icon :name="$icon" class="h-10 w-auto sm:max-lg:mx-auto"/><h3 class="ty-why-item-title mt-3 max-sm:mt-2">{{ $t }}</h3><p class="ty-why-item-text mt-1 max-sm:mt-0 text-sm text-white/90">{{ $x }}</p></li>
            @endforeach
        </ul>
    </div>
    <div class="relative min-h-[300px] sm:min-h-72"><x-design-picture name="why-photo" sizes="(min-width: 1024px) 50vw, 100vw" alt="Why choose Go France Tours" class="absolute inset-0 h-full w-full object-cover"/></div>
</section>
