<section @class(['bg-brand-cream' => ! empty($s['flip'])]) aria-labelledby="s{{ $n }}">
    <div class="container-x grid items-center gap-10 py-14 lg:grid-cols-2 lg:py-20">
        @if(! empty($s['image']))
            <x-picture :path="$s['image']" alt="" sizes="(min-width: 1024px) 50vw, 100vw" class="w-full rounded object-cover {{ ! empty($s['flip']) ? 'lg:order-last' : '' }}"/>
        @endif
        <div class="mobile-center">
            <h2 id="s{{ $n }}" class="ty-intro-title">{{ $s['title'] }}</h2>
            @foreach(preg_split('/\n{2,}/', $s['text']) as $para)<p class="ty-intro-text mt-4 text-ink-soft sm:text-lg">{{ $para }}</p>@endforeach
            @if(! empty($s['bullets']))
                <ul class="mt-5 space-y-2.5 text-left">
                    @foreach($s['bullets'] as $b)<li class="ty-intro-bullet flex gap-2.5"><x-icon name="check" class="mt-1 size-4 shrink-0 text-brand-red"/>{{ $b }}</li>@endforeach
                </ul>
            @endif
            @if(! empty($s['button']))<button type="button" class="btn btn-primary btn-lg mt-8" @click="$store.modal.show()">{{ $s['button'] }}</button>@endif
        </div>
    </div>
</section>
