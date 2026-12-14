{{-- Closing call to action, measured on the source: cream band, one centred column 20px apart. --}}
<section class="bg-brand-cream">
    <div class="container-x flex flex-col items-center py-[60px] text-center md:pt-[70px]">
        <p class="ty-cta-line text-brand-charcoal md:max-w-[70%]">Request your custom quote today and start planning your dream trip!</p>
        <button type="button" class="btn btn-primary btn-quote mt-[35px]" @click="$store.modal.show()">Request A Quote</button>
        @if(! empty($site['phone']))
            <div class="mt-5 flex flex-col items-center gap-5 text-brand-blue md:py-2.5">
                <p class="ty-cta-line-b">Consult with our Travel Specialists at</p>
                <p class="ty-cta-phone"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}" class="hover:underline">{{ $site['phone_display'] ?: $site['phone'] }}</a></p>
            </div>
        @endif
    </div>
</section>
