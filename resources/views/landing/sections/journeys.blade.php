<section aria-labelledby="s{{ $n }}">
    <div class="container-x py-14 lg:py-20">
        <div class="mx-auto max-w-3xl text-center">
            <h2 id="s{{ $n }}" class="ty-journeys-title">{{ $s['title'] }}</h2>
            <p class="ty-journeys-lead mt-4 text-ink-soft">{{ $s['text'] }}</p>
        </div>
        <ul class="mt-10 grid gap-6 md:grid-cols-3">
            @foreach($s['cards'] as $c)
                <li class="card flex flex-col border border-gray-200">
                    @if(! empty($c['image']))<x-picture :path="$c['image']" alt="" sizes="(min-width: 768px) 33vw, 100vw" class="aspect-[4/3] w-full object-cover"/>@endif
                    <div class="flex flex-1 flex-col p-5">
                        <p class="ty-journey-reviews flex items-center gap-2 text-xs text-ink-soft"><x-five-stars/> {{ $c['reviews'] }} reviews</p>
                        <h3 class="ty-journey-title mt-2">{{ $c['title'] }}</h3>
                        <p class="ty-journey-subtitle text-sm font-semibold text-brand-blue">{{ $c['subtitle'] }}</p>
                        <p class="ty-journey-text mt-3 text-sm text-ink-soft">{{ $c['text'] }}</p>
                        <ul class="mt-4 space-y-1.5 text-sm">
                            @foreach($c['points'] as $point)<li class="ty-journey-point flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-red"/>{{ $point }}</li>@endforeach
                        </ul>
                        <div class="mt-auto flex flex-wrap items-center justify-between gap-y-2 pt-5">
                            <button type="button" class="btn btn-primary btn-journey" data-title="Get a quote: {{ $c['title'] }}" data-prefill="Interested in: {{ $c['title'] }}." @click="$store.modal.show({...$el.dataset})">Get a Quote</button>
                            <button type="button" class="btn btn-outline-red btn-ask" data-title="Ask us a question" data-prefill="Question about {{ $c['title'] }}: " @click="$store.modal.show({...$el.dataset})">Ask Us A Question</button>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
