<section class="bg-brand-red text-white">
    <div class="container-x flex flex-col items-center gap-5 py-12 text-center">
        <h2 class="ty-offer-title">{{ $title ?? 'Special Offers for All Travelers' }}</h2>
        <p class="ty-offer-text max-w-2xl text-lg">{{ $text ?? 'Save up to $1,000 on your 2026 autumn tour! Reserve by April 20 and secure your dream vacation. It’s time to explore France!' }}</p>
        <button type="button" class="btn btn-white btn-lg" data-title="{{ $title ?? 'Special Offers for All Travelers' }}" @click="$store.modal.show({form:'header_modal', ...$el.dataset})">{{ $button ?? 'Get Offer Now!' }}</button>
    </div>
</section>
