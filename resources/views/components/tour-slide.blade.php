{{-- One slide of the home page "Top All-Inclusive Tours" carousels, measured on gofrancetours.com: grey card, 300px photo
     (240px on phones) with the discount and "booked this month" pills, title and price, inclusions, quote button. --}}
@props(['package'])
@php
    $p = $package;
    $included = array_slice(array_values(array_filter(preg_split('/\r?\n/', (string) $p->tourType?->inclusions))), 0, 4);
@endphp
<li {{ $attributes->merge(['class' => 'tour-slide']) }}>
    <div class="relative h-[240px] shrink-0 bg-brand-sky md:h-[300px]">
        <a href="{{ $p->url() }}" class="tour-slide-photo" tabindex="-1" aria-hidden="true"><x-picture :path="$p->coverPath()" alt="" sizes="(min-width: 1025px) 425px, 100vw" class="h-full w-full object-cover"/></a>
        @if($p->discountPercent())
            <span class="pointer-events-none absolute right-5 top-5 flex h-[31px] items-center gap-2 rounded-full bg-brand-red pl-5 pr-5 text-lg font-semibold uppercase text-white">
                <svg viewBox="0 0 24 24" class="size-6" aria-hidden="true"><path fill="currentColor" d="m12 1 2.6 2.2 3.4-.3.9 3.3 2.900 1.9-1.3 3.100 1.3 3.200-2.900 1.800-.9 3.300-3.400-.2L12 21.500l-2.600-2.2-3.400.2-.9-3.300-2.900-1.800 1.300-3.200L2.200 8.100l2.900-1.900.9-3.300 3.400.3z"/><path stroke="var(--color-brand-red)" stroke-width="1.5" stroke-linecap="round" fill="none" d="m9 15 6-7.500M9.300 8.700h.01M14.700 14h.01"/></svg>
                {{ $p->discountPercent() }}% off
            </span>
        @endif
        @if($p->booked_month)<span class="pointer-events-none absolute bottom-2.5 left-2.5 rounded-full bg-brand-blue px-2.5 font-tight text-xs uppercase leading-[22px] text-white md:bottom-5 md:left-5">{{ $p->booked_month }} People Booked This Month</span>@endif
    </div>
    <div class="flex flex-1 flex-col p-5 text-brand-navy">
        <p class="hidden h-[27px] items-center gap-1 font-tight text-sm uppercase md:flex"><x-icon name="calendar" class="size-[22px] shrink-0 text-brand-red"/> Custom built itinerary</p>
        <div class="flex min-h-14 items-start justify-between gap-3 md:mt-2.5">
            <h4 class="mt-1 max-w-[58%] text-xl font-bold capitalize leading-[1.2] md:mt-1.5 md:text-lg"><a href="{{ $p->url() }}" class="hover:text-brand-red">{{ $p->title }}</a></h4>
            <p class="shrink-0 text-right">
                @if($p->hasSale())<span class="block text-sm font-medium leading-[17px] text-brand-blue line-through">From ${{ number_format($p->price_was) }}</span>@endif
                <span class="mt-2.5 block font-tight text-2xl font-bold leading-[29px]">{{ $p->price_from ? '$'.number_format($p->price_from) : 'Price on request' }}</span>
            </p>
        </div>
        @if($p->review_count)
            <p class="mt-5 flex h-[21px] items-center gap-[3px] font-tight text-xs uppercase md:text-sm"><svg viewBox="0 0 24 24" class="ml-0.5 size-[18px] shrink-0 text-brand-star-yellow" aria-hidden="true"><path fill="currentColor" d="m12 1.500 3.200 6.700 7.300.9-5.400 5.100 1.400 7.300L12 17.900l-6.500 3.600 1.400-7.300L1.500 9.100l7.300-.9z"/></svg> {{ $p->review_count }} Customer Reviews</p>
        @endif
        @if($included)
            <p class="mt-[17px] text-base font-bold leading-[19px] md:mt-5">Package Inclusions:</p>
            <ul class="mt-5 grid grid-cols-2 gap-y-[15px] font-tight text-sm leading-[17px]">
                @foreach($included as $line)<li><span aria-hidden="true">✓</span> {{ $line }}</li>@endforeach
            </ul>
        @endif
        <div class="mt-auto pt-[25px]">
            <a href="{{ $p->url() }}" class="flex w-fit items-center gap-1.5 text-sm font-medium leading-[15px] text-brand-red hover:underline" aria-label="More info: {{ $p->title }}">More Info <x-icon name="arrow-right" class="size-3.5"/></a>
            <button type="button" class="btn btn-primary mt-[23px] min-h-[50px] w-full rounded-none font-lexend text-xl font-semibold uppercase" data-title="Get a quote: {{ $p->title }}"
                    @click="$store.modal.show({form:'package_quote', packageId: {{ $p->id }}, ...$el.dataset})">Get Free Quote</button>
        </div>
    </div>
</li>
