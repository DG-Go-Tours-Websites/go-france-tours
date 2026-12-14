{{-- The lavender counters band of the source: home and inner pages. $start = the heading's first word ("Start" on About). --}}
<section class="relative isolate overflow-hidden bg-brand-navy-dark" aria-labelledby="adventure-title">
    <x-design-picture name="adventure" alt="" sizes="100vw" class="absolute inset-0 -z-10 h-full w-full object-cover"/>
    <div class="absolute inset-0 -z-10 bg-brand-navy-dark/40"></div>
    <div class="container-x {{ $padding ?? 'py-[45px] md:py-[120px]' }} text-center text-white">
        <h2 id="adventure-title" class="font-sans text-[25px] font-bold leading-[1.2] text-white md:text-[40px]">{{ $start ?? 'Embark on' }} Your Next Adventure<br class="max-md:hidden"> Book Your Dream Tour Today!</h2>
        {{-- number first, then its label: the order it is read and copied in --}}
        <ul class="mx-auto mt-10 grid max-w-[324px] grid-cols-2 gap-x-9 gap-y-[30px] sm:max-w-[740px] sm:gap-5 md:grid-cols-4 md:mt-[50px]">
            @foreach([[214, 'France', 'Locations'], [149, 'Private', 'Tours'], [12, 'Personal', 'Advisors'], [7, 'Days', 'Support']] as [$n, $first, $second])
                <li class="flex min-h-[120px] flex-col items-center rounded-[15px] border-2 border-white px-2 py-[15px] md:min-h-[182px] md:py-[30px]">
                    <span class="text-[30px] font-bold leading-none md:text-[49px]" data-count-to="{{ $n }}">{{ $n }}</span>
                    <span class="mt-3 text-base uppercase leading-[1.2] md:mt-[26px] md:text-lg">{{ $first }}<br> {{ $second }}</span>
                </li>
            @endforeach
        </ul>
        <button type="button" class="btn btn-cream mt-10 {{ $buttonClass ?? '' }}" @click="$store.modal.show()">Get Quote Now!</button>
    </div>
</section>
