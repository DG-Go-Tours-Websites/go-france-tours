{{-- Measured on the source: a dotted blue band with a full-width logo marquee (6 slots, 3 on tablets, 1 on phones,
     4s per logo, pauses on hover; a plain wrapped list for reduced motion). The second list only closes the loop. --}}
@php $partners = ['Go Irish Tours', 'Go Euro Golf', 'Stagit.ie', 'Go Scottish Tours', 'Go Iceland Tours', 'Henit.ie', 'Go Asian Tours', 'GoRail Travel', 'Go Italia Trips']; @endphp
<section class="bg-brand-blue bg-[radial-gradient(rgb(255_255_255/0.05)_1px,transparent_1px)] bg-[length:20px_20px] text-white" aria-labelledby="partners-title">
    <div class="px-[15px] py-[60px] md:px-[30px] md:py-[90px]">
        <h2 id="partners-title" class="ty-partners-title text-center">Our Partners</h2>
        <div class="marquee mt-[30px] [container-type:inline-size] md:mt-[60px]" style="--marquee-duration: {{ count($partners) * 4 }}s">
            <div class="marquee-track">
                @foreach([0, 1] as $copy)
                    <ul class="flex shrink-0 items-center motion-reduce:flex-wrap motion-reduce:justify-center" @if($copy) aria-hidden="true" @endif>
                        @foreach($partners as $i => $name)
                            {{-- eager: a lazy logo would still be missing when it slides into view --}}
                            <li class="flex w-[100cqw] shrink-0 items-center justify-center self-stretch border-r border-white/8 px-[50px] md:w-[33.333cqw] lg:w-[16.667cqw]"><x-design-picture :name="'partner-'.($i + 1)" :alt="$copy ? '' : $name" class="h-auto max-w-full"/></li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
    </div>
</section>
