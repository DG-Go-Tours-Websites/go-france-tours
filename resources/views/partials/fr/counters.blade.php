<section class="bg-brand-sky text-brand-navy">
    <div class="container-x py-12 text-center">
        <p class="ty-counters-title font-display text-xl font-bold sm:text-2xl">Embark on Your Next Adventure Book Your Dream Tour Today!</p>
        <dl class="mt-8 grid grid-cols-2 gap-8 lg:grid-cols-4">
            @foreach([[214, 'France Locations'], [149, 'Private Tours'], [12, 'Personal Advisors'], [7, 'Days Support']] as [$n, $label])
                <div class="flex flex-col"><dt class="ty-counter-label order-2 mt-1 text-sm font-bold uppercase">{{ $label }}</dt><dd class="font-display text-5xl font-extrabold" data-count-to="{{ $n }}">{{ $n }}</dd></div>
            @endforeach
        </dl>
        <button type="button" class="btn btn-primary mt-8" @click="$store.modal.show()">Get Quote Now!</button>
    </div>
</section>
