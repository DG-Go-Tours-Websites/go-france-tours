<section class="bg-brand-blue text-white" aria-labelledby="s{{ $n }}">
    <div class="container-x flex flex-col items-center gap-4 py-12 text-center">
        <h2 id="s{{ $n }}" class="ty-custom-title">{{ $s['title'] }}</h2>
        <p class="ty-custom-text max-w-2xl text-lg text-white/90">{{ $s['text'] }}</p>
        <button type="button" class="btn btn-primary btn-lg" @click="$store.modal.show()">{{ $s['button'] }}</button>
    </div>
</section>
