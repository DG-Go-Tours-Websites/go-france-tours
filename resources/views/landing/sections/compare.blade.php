<section class="bg-brand-sky/40" aria-labelledby="s{{ $n }}">
    <div class="container-x py-14 lg:py-20">
        <div class="mx-auto max-w-3xl text-center">
            <h2 id="s{{ $n }}" class="ty-compare-title">{{ $s['title'] }}</h2>
            <p class="ty-compare-lead mt-4 text-ink-soft">{{ $s['text'] }}</p>
        </div>
        <div class="mx-auto mt-10 grid max-w-5xl gap-6 md:grid-cols-2">
            @foreach($s['columns'] as $i => $c)
                <div class="flex flex-col rounded p-6 sm:p-8 {{ $i === 0 ? 'bg-brand-blue text-white' : 'border border-gray-200 bg-white' }}">
                    @if(! empty($c['eyebrow']))<p class="{{ $i === 0 ? 'ty-compare-eyebrow' : 'ty-compare-eyebrow-b' }} text-xs font-bold uppercase tracking-wide {{ $i === 0 ? 'text-brand-gold' : 'text-brand-red' }}">{{ $c['eyebrow'] }}</p>@endif
                    <h3 class="ty-compare-col mt-2">{{ $c['title'] }}</h3>
                    <ul class="mt-5 space-y-4">
                        @foreach($c['points'] as $point)
                            <li class="flex gap-3"><x-icon :name="$i === 0 ? 'check' : 'x'" class="mt-1 size-4 shrink-0"/><span><span class="{{ $i === 0 ? 'ty-point-title' : 'ty-point-title-b' }} block font-bold">{{ $point['title'] }}</span><span class="{{ $i === 0 ? 'ty-point-text' : 'ty-point-text-b' }} block text-sm {{ $i === 0 ? 'text-white/85' : 'text-ink-soft' }}">{{ $point['text'] }}</span></span></li>
                        @endforeach
                    </ul>
                    @if(! empty($c['button']))<div class="mt-auto pt-6"><button type="button" class="btn btn-campaign max-sm:!min-h-[51px] max-sm:!w-auto max-sm:!text-[1.1875rem] sm:!min-h-14 sm:!w-full {{ $i === 0 ? 'btn-primary' : 'btn-outline-red' }}" @click="$store.modal.show()">{{ $c['button'] }}</button></div>@endif
                </div>
            @endforeach
        </div>
    </div>
</section>
