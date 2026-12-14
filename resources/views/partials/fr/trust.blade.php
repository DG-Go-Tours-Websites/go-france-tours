{{-- Four promises: a slider with side arrows on phones (as on the source), a grid from tablets up. --}}
<section class="relative bg-brand-cream" aria-label="Why book with us" x-data="autoSlide(5000)">
    <ul x-ref="row" class="container-x flex snap-x snap-mandatory overflow-x-auto py-2.5 [scrollbar-width:none] sm:grid sm:grid-cols-2 sm:gap-5 sm:py-6 lg:grid-cols-4">
        @foreach([['globe', 'Personalized Travel', 'Trips tailored to your style and budget.'], ['bookmark', 'Easy Planning', 'Stress-free booking from start to finish.'],
            ['compass', 'Unique Adventures', 'Memorable experiences, crafted for you.'], ['map-pins', 'Seamless Journeys', 'We handle the details, you enjoy the trip.']] as [$icon, $t, $x])
            <li class="flex w-full shrink-0 snap-center flex-col items-center gap-2 px-8 text-center sm:w-auto sm:flex-row sm:gap-3 sm:px-0 sm:text-left">
                <span class="grid size-[55px] shrink-0 place-items-center rounded-full bg-brand-red text-white"><x-trust-icon :name="$icon" class="size-[35px]"/></span>
                <span><span class="ty-trust-title block font-bold">{{ $t }}</span><span class="ty-trust-text block text-sm text-ink-soft">{{ $x }}</span></span>
            </li>
        @endforeach
    </ul>
    @foreach([-1 => ['Previous', 'left-0', 'm15 5-7 7 7 7'], 1 => ['Next', 'right-0', 'm9 5 7 7-7 7']] as $dir => [$label, $side, $path])
        <button type="button" class="absolute top-1/2 {{ $side }} grid h-10 w-7 -translate-y-1/2 place-items-center text-ink-soft sm:hidden" aria-label="{{ $label }}" @click="move({{ $dir }}, true)">
            <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="{{ $path }}"/></svg></button>
    @endforeach
</section>
