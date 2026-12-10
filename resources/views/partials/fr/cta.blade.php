<section class="bg-brand-cream">
    <div class="container-x py-12 text-center">
        <p class="ty-cta-line text-lg text-brand-link sm:text-xl">Request your custom quote today and start planning your dream trip.</p>
        <button type="button" class="btn btn-primary mt-5" @click="$store.modal.show()">Request a Quote</button>
        @if(! empty($site['phone']))
            <p class="ty-cta-line-b mt-4 text-brand-link">Consult with our Travel Specialists at</p>
            <p class="ty-cta-phone font-serif text-2xl text-brand-link"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}">{{ $site['phone_display'] ?: $site['phone'] }}</a></p>
        @endif
    </div>
</section>
