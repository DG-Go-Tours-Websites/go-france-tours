<section aria-labelledby="s{{ $n }}">
    <div class="container-x py-14 lg:py-20">
        <h2 id="s{{ $n }}" class="ty-steps-title text-center text-brand-blue">{{ $s['title'] }}</h2>
        <ol class="mt-10 space-y-10">
            @foreach($s['items'] as $i => $step)
                <li class="grid items-center gap-6 md:grid-cols-2">
                    @if(! empty($step['image']))<x-picture :path="$step['image']" alt="" sizes="(min-width: 768px) 50vw, 100vw" class="aspect-video w-full rounded object-cover {{ $i % 2 ? 'md:order-last' : '' }}"/>@endif
                    <div class="mobile-center-md">
                        <p class="ty-step-num text-sm font-bold uppercase text-brand-red">Step {{ $i + 1 }}</p>
                        <h3 class="ty-step-title mt-1">{{ $step['title'] }}</h3>
                        <p class="ty-step-text mt-3 text-ink-soft">{{ $step['text'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>
