<section class="bg-brand-cream" aria-label="Why book with us">
    <ul class="container-x grid gap-5 py-6 sm:grid-cols-2 lg:grid-cols-4">
        @foreach([['globe', 'Personalized Travel', 'Trips tailored to your style and budget.'], ['bookmark', 'Easy Planning', 'Stress-free booking from start to finish.'],
            ['compass', 'Unique Adventures', 'Memorable experiences, crafted for you.'], ['map-pins', 'Seamless Journeys', 'We handle the details, you enjoy the trip.']] as [$icon, $t, $x])
            <li class="flex items-center gap-3">
                <span class="grid size-[55px] shrink-0 place-items-center rounded-full bg-brand-red text-white"><x-trust-icon :name="$icon" class="size-[35px]"/></span>
                <span><span class="ty-trust-title block font-bold">{{ $t }}</span><span class="ty-trust-text block text-sm text-ink-soft">{{ $x }}</span></span>
            </li>
        @endforeach
    </ul>
</section>
