{{-- Measured on the source: 1290px wide, four shadowed cards 20px apart (first one blue), each a 48px icon badge, title
     and text; two per row on tablets, a swipe row on phones. The icons are the source's own SVGs.
     $peek (home, FAQs and the tour type pages): on phones a looping slider with bars, the next card peeking in. It does not move by itself. --}}
@php $peek = $peek ?? false; @endphp
<section class="bg-brand-cream" aria-labelledby="booking-title">
    <div class="mx-auto w-full max-w-[1330px] px-5 py-[45px] md:py-[90px]">
        <h2 id="booking-title" class="ty-booking-title mx-auto max-w-[640px] text-center text-brand-blue max-md:tracking-[-1px]">Stress-Free Payments with Our Simple Online Booking System</h2>
        <p class="ty-booking-lead mx-auto mt-5 max-w-[901px] text-center text-ink-soft">Planning a group trip to France should be simple. Our secure online booking system makes payments easy, organized, and worry-free.</p>
        @if($peek)<div class="mt-8 md:mt-12" data-loop-carousel="(max-width: 39.99rem)" data-autoplay="off" data-dot-label="card" role="group" aria-label="Online booking benefits"><div class="peek-viewport peek-booking" data-loop-view>@endif
        <ol class="{{ $peek ? 'peek-track sm:flex sm:snap-x sm:snap-mandatory sm:gap-5 sm:overflow-x-auto sm:py-2.5' : 'mt-8 flex snap-x snap-mandatory gap-5 overflow-x-auto py-2.5 md:mt-12' }} md:grid md:grid-cols-2 md:overflow-visible lg:grid-cols-4" @if($peek) data-loop-track @endif>
            @foreach([
                ['No More Payment Hassles', 'Each traveler pays individually online — no collecting or tracking funds.', '#EE9B00', 'bg-[#ee9b00]/15 border-[#ee9b00]/30',
                    '<rect x="2" y="6" width="18" height="13" rx="2"/><path d="M6 6V5a5 5 0 0 1 10 0v1"/><circle cx="11" cy="13" r="1.5"/>'],
                ['Fast & Secure Payments', 'Safe, reliable transactions you can trust from anywhere.', '#0A9396', 'bg-[#0a9396]/10 border-[#0a9396]/20',
                    '<path d="M11 2s-8 3.5-8 9v5l8 4 8-4v-5c0-5.5-8-9-8-9z"/><polyline points="8,11 10.5,13.5 15,9"/>'],
                ['Instant Booking Confirmation', 'Bookings are confirmed immediately once payments are completed.', '#9E6C00', 'bg-[#9e6c00]/10 border-[#9e6c00]/20',
                    '<circle cx="11" cy="11" r="9"/><polyline points="7,11 10,14 15,9"/>'],
                ['Flexible Payment Options', 'Multiple payment choices to suit every traveler in your group.', '#4CC9F0', 'bg-[#4cc9f0]/10 border-[#4cc9f0]/25',
                    '<rect x="2" y="5" width="18" height="13" rx="2"/><path d="M2 10h18"/><path d="M6 15h2M10 15h4"/>'],
            ] as $i => [$title, $text, $colour, $badge, $icon])
                <li class="flex min-h-[250px] w-full shrink-0 sm:w-[85%] snap-center flex-col justify-center gap-5 rounded border-[0.5px] border-booking-ink/10 px-[25.6px] pt-[28.8px] pb-8 text-left shadow-[0_0_10px_0_rgb(0_48_73/0.08)] md:min-h-0 md:w-auto md:justify-start {{ $i === 0 ? 'bg-brand-blue text-white' : 'bg-white' }}">
                    <span class="grid size-12 shrink-0 place-items-center rounded-full border-[0.5px] {{ $badge }}">
                        <svg viewBox="0 0 22 22" class="size-[22px]" fill="none" stroke="{{ $colour }}" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $icon !!}</svg>
                    </span>
                    <h3 class="ty-booking-card-title {{ $i === 0 ? 'text-white' : 'text-booking-ink' }}">{{ $title }}</h3>
                    <p class="ty-booking-card-text {{ $i === 0 ? 'text-white/75' : 'text-booking-soft' }}">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
        @if($peek)</div><div class="peek-dots peek-booking" data-dots></div></div>@endif
    </div>
</section>
