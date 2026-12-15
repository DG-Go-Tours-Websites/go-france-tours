{{-- Why Us: blue band with the numbered step names (the source's number images), then one row per step, picture
     right, left, right … On phones the text comes first and there is no blue band (as on the source). Photos keep
     their own shape. --}}
<section class="bg-brand-blue text-white max-sm:hidden" aria-labelledby="s{{ $n }}">
    <div class="container-x py-[45px] lg:pb-[90px] lg:pt-[60px]">
        <h2 id="s{{ $n }}" class="ty-steps-title text-center uppercase">{{ $s['title'] }}</h2>
        <ol class="mx-auto mt-[58px] grid w-[15.625rem] gap-5 sm:w-auto sm:grid-cols-2 md:grid-cols-3 lg:mt-[50px] xl:max-w-[73.125rem] xl:grid-cols-5">
            @foreach($s['items'] as $i => $step)
                <li class="flex flex-col items-start gap-[14px] sm:flex-row sm:items-center sm:gap-[15px]">
                    @if($i < 5)
                        <img src="{{ asset('images/france/why-num-'.($i + 1).'.png') }}" alt="" width="68" height="68" loading="lazy" class="size-[125px] shrink-0 sm:size-[68px]">
                    @endif
                    <span class="text-xl leading-6 sm:max-w-[8.4375rem]">{{ $step['title'] }}</span>
                </li>
            @endforeach
        </ol>
    </div>
</section>
@foreach($s['items'] as $i => $step)
    <section @class(['bg-brand-cream' => $i % 2])>
        <div class="container-x grid items-center gap-[50px] py-[45px] md:grid-cols-2 md:gap-0 lg:py-[100px]">
            <div @class(['md:pr-[60px]' => ! ($i % 2), 'md:pl-[60px]' => $i % 2])>
                <p class="ty-step-num italic text-brand-peach">Step {{ $i + 1 }}</p>
                <h3 class="ty-step-title mt-[5px] text-brand-blue">{{ $step['title'] }}</h3>
                <p class="ty-step-text mt-5 text-ink-soft lg:mt-[22px]">{{ $step['text'] }}</p>
            </div>
            @if(! empty($step['image']))
                <div @class(['pr-5 md:px-[10px]' => ! ($i % 2), 'pl-5 md:order-first md:px-[10px]' => $i % 2])>
                    <x-picture :path="$step['image']" alt="" sizes="(min-width: 768px) 50vw, 100vw" class="h-auto w-full {{ $i % 2 ? 'shadow-[-15px_15px_0_var(--color-brand-lake)]' : 'shadow-[15px_-15px_0_var(--color-brand-frost)]' }}"/>
                </div>
            @endif
        </div>
    </section>
@endforeach
