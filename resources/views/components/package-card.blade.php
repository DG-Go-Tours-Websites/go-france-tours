{{-- Package card of gofrancetours.com: photo with the discount and "booked this month" labels, price, inclusions, buttons. --}}
@props(['package', 'heading' => 'h3'])
@php
    $p = $package;
    $included = array_slice(array_values(array_filter(preg_split('/\r?\n/', (string) $p->tourType?->inclusions))), 0, 4);
@endphp
<article {{ $attributes->merge(['class' => 'card flex flex-col border border-gray-200']) }}>
    <div class="relative aspect-[4/3] overflow-hidden bg-brand-sky">
        <a href="{{ $p->url() }}" tabindex="-1" aria-hidden="true"><x-picture :path="$p->coverPath()" alt="" sizes="(min-width: 1024px) 24rem, 85vw" class="h-full w-full object-cover"/></a>
        @if($p->discountPercent())<span class="ty-card-discount absolute right-3 top-3 rounded-full bg-brand-red px-3 py-1 text-xs font-bold text-white">{{ $p->discountPercent() }}% off</span>@endif
        @if($p->booked_month)<span class="ty-card-booked absolute bottom-3 left-3 rounded bg-brand-blue px-2.5 py-1 text-[0.7rem] font-semibold text-white">{{ $p->booked_month }} People Booked This Month</span>@endif
    </div>
    <div class="flex flex-1 flex-col p-4">
        <p class="ty-card-custom flex items-center gap-2 text-xs text-ink-soft"><x-icon name="calendar" class="size-3.5"/> Custom built itinerary</p>
        <div class="mt-2 flex items-start justify-between gap-3">
            <{{ $heading }} class="ty-card-title font-bold leading-snug"><a href="{{ $p->url() }}" class="hover:text-brand-red">{{ $p->title }}</a></{{ $heading }}>
            <p class="shrink-0 text-right">
                @if($p->hasSale())<span class="ty-card-was block text-xs text-ink-soft line-through">From ${{ number_format($p->price_was) }}</span>@endif
                <span class="ty-card-price block font-tight text-2xl font-bold">{{ $p->price_from ? '$'.number_format($p->price_from) : 'Price on request' }}</span>
            </p>
        </div>
        @if($p->review_count)<p class="ty-card-reviews mt-2 flex items-center gap-2 text-xs text-ink-soft"><x-five-stars/> {{ $p->review_count }} Customer Reviews</p>@endif
        @if($included)
            <p class="ty-card-inclh mt-3 border-t border-gray-200 pt-3 text-sm font-bold">Package Inclusions:</p>
            <ul class="ty-card-incl mt-2 grid grid-cols-2 gap-x-3 gap-y-1 text-xs text-ink-soft">
                @foreach($included as $line)<li class="flex items-start gap-1.5"><x-icon name="check" class="mt-px size-3.5 shrink-0 text-brand-blue"/>{{ $line }}</li>@endforeach
            </ul>
        @endif
        <div class="mt-auto pt-4">
            <a href="{{ $p->url() }}" class="ty-card-more inline-flex items-center gap-1.5 text-sm font-bold text-brand-red hover:underline" aria-label="More info: {{ $p->title }}">More Info <x-icon name="arrow-right" class="size-4"/></a>
            <button type="button" class="btn btn-primary mt-3 w-full font-lexend uppercase" data-title="Get a quote: {{ $p->title }}"
                    @click="$store.modal.show({form:'package_quote', packageId: {{ $p->id }}, ...$el.dataset})">Get Free Quote</button>
        </div>
    </div>
</article>
