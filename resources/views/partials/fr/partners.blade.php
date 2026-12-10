@php $partners = ['Go Irish Tours', 'Go Euro Golf', 'Stagit.ie', 'Go Scottish Tours', 'Go Iceland Tours', 'Henit.ie', 'Go Asian Tours', 'GoRail Travel', 'Go Italia Trips']; @endphp
<section class="bg-brand-blue text-white" aria-labelledby="partners-title">
    <div class="container-x py-12">
        <h2 id="partners-title" class="ty-partners-title text-center">Our Partners</h2>
        <ul class="mt-8 flex snap-x gap-10 overflow-x-auto pb-2" data-carousel="all" data-carousel-light>
            @foreach($partners as $i => $name)
                <li class="flex w-40 shrink-0 snap-start items-center justify-center"><x-design-picture :name="'partner-'.($i + 1)" :alt="$name" class="max-h-16 w-auto max-w-full"/></li>
            @endforeach
        </ul>
    </div>
</section>
