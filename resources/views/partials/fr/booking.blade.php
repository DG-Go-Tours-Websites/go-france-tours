<section class="bg-brand-cream" aria-labelledby="booking-title">
    <div class="container-x py-14 lg:py-20">
        <h2 id="booking-title" class="ty-booking-title mx-auto max-w-2xl text-center text-brand-blue">Stress-Free Payments with Our Simple Online Booking System</h2>
        <p class="ty-booking-lead mx-auto mt-4 max-w-2xl text-center text-ink-soft">Planning a group trip to France should be simple. Our secure online booking system makes payments easy, organized, and worry-free.</p>
        <ol class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach([['No More Payment Hassles', 'Each traveler pays individually online — no collecting or tracking funds.'], ['Fast & Secure Payments', 'Safe, reliable transactions you can trust from anywhere.'],
                ['Instant Booking Confirmation', 'Bookings are confirmed immediately once payments are completed.'], ['Flexible Payment Options', 'Multiple payment choices to suit every traveler in your group.']] as $i => [$t, $x])
                <li class="rounded border border-gray-200 p-6 {{ $i === 0 ? 'bg-brand-blue text-white' : 'bg-white' }}">
                    <span class="grid size-10 place-items-center rounded-full bg-brand-sky-light text-sm font-bold text-brand-blue">0{{ $i + 1 }}</span>
                    <h3 class="ty-booking-card-title mt-4">{{ $t }}</h3>
                    <p class="ty-booking-card-text mt-2 text-sm {{ $i === 0 ? 'text-white/90' : 'text-ink-soft' }}">{{ $x }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
