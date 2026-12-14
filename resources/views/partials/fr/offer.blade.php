{{-- Offer banner of the tour type pages: red card, the source's umbrella picture and badge on the left. --}}
<section aria-label="Special offer">
    {{-- the source's spacing above and below the card: 15px on phones, 90px on wide screens --}}
    <div class="container-x py-[15px] lg:py-[90px]">
        <div class="overflow-hidden rounded-[10px] bg-brand-red text-white md:flex">
            <div class="relative flex min-h-48 items-center justify-end p-4 md:w-[45%] md:py-[35px]">
                <x-design-picture name="offer-umbrella" class="absolute inset-0 h-full w-full object-cover object-right"/>
                <x-design-picture name="offer-badge" alt="Get $1,000 off" class="relative h-auto w-32 md:w-40"/>
            </div>
            <div class="flex flex-1 flex-col justify-center gap-3 p-6 max-md:items-center max-md:text-center md:items-start md:px-10 md:py-[35px]">
                <h2 class="ty-offer-title">{{ $title ?? 'Special Offers for All Travelers' }}</h2>
                <p class="ty-offer-text max-w-2xl text-lg">{{ $text ?? 'Save up to $1,000 on your 2026 autumn tour! Reserve by April 20 and secure your dream vacation. It’s time to explore France!' }}</p>
                <button type="button" class="btn btn-white btn-cta !min-h-12" data-title="{{ $title ?? 'Special Offers for All Travelers' }}" @click="$store.modal.show({form:'header_modal', ...$el.dataset})">{{ $button ?? 'Get Offer Now!' }}</button>
            </div>
        </div>
    </div>
</section>
