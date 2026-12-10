<section class="grid bg-brand-blue text-white lg:grid-cols-2" aria-labelledby="why-title">
    <div class="mobile-center px-6 py-14 sm:px-12 lg:py-20 lg:pl-[max(3rem,calc((100vw-1390px)/2+1.5rem))]">
        <h2 id="why-title" class="ty-why-title max-w-sm">Why Choose Go France Tours?</h2>
        <ul class="mt-10 grid gap-x-8 gap-y-9 sm:grid-cols-2">
            @foreach([['pin', 'Curated Journeys', 'Carefully crafted tours across France.'], ['users', 'Local Insights', 'Authentic experiences led by experts.'],
                ['adjust', 'Tailored For You', 'Trips designed around your style.'], ['dollar', 'Value For All Budgets', 'Options for every price range.'],
                ['shield', 'Hassle-Free Travel', 'We handle all the details.'], ['headset', '24/7 Support', 'Help whenever you need it.']] as [$icon, $t, $x])
                <li><x-icon :name="$icon" class="size-9 max-lg:mx-auto"/><h3 class="ty-why-item-title mt-3">{{ $t }}</h3><p class="ty-why-item-text mt-1 text-sm text-white/90">{{ $x }}</p></li>
            @endforeach
        </ul>
    </div>
    <div class="relative min-h-72"><x-design-picture name="why-photo" sizes="(min-width: 1024px) 50vw, 100vw" alt="Why choose Go France Tours" class="absolute inset-0 h-full w-full object-cover"/></div>
</section>
