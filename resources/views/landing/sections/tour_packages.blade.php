@php $list = \App\Models\Package::published()->whereHas('tourType', fn ($q) => $q->where('slug', $s['tour_type']))->with(['tourType', 'images'])->get(); @endphp
<section class="bg-brand-cream" aria-label="Packages">
    <div class="container-x py-14 lg:py-20">
        <p class="ty-showing mb-6 text-sm text-ink-soft">Showing 1–{{ $list->count() }} of {{ $list->count() }} Packages</p>
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($list as $p)<x-package-card :package="$p" heading="h2"/>@endforeach
        </div>
    </div>
</section>
