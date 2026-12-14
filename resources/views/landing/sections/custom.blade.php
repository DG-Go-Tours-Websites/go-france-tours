<section class="bg-brand-cream" aria-labelledby="s{{ $n }}">
    <div class="container-x flex flex-col items-center gap-4 py-12 text-center">
        <h2 id="s{{ $n }}" class="ty-packages-title text-brand-blue">{{ $s['title'] }}</h2>
        <p class="ty-custom-text max-w-4xl text-ink-soft">{{ $s['text'] }}</p>
        <button type="button" class="btn btn-primary btn-campaign max-sm:!min-h-[47px] max-sm:!text-base" @click="$store.modal.show()">{{ $s['button'] }}</button>
    </div>
</section>
