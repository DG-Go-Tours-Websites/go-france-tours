{{-- One destination or travel style: $item, $label (H1), $packages, $others, $itemRoute, $faqs, $ownFaqs. --}}
@include('partials.fr.survey-hero', ['title' => $label, 'lead' => $item->summary, 'photo' => $item->image])
<section class="bg-brand-cream" aria-labelledby="trips-title">
    <div class="container-x py-14">
        <h2 id="trips-title" class="text-center !font-sans">Packages: {{ $item->name }}</h2>
        @if($item->description)<div class="prose-ggt mx-auto mt-5">{!! $item->description !!}</div>@endif
        @if($packages->isEmpty())<p class="mt-6 text-center text-ink-soft">Ask us for a tailored trip.</p>
        @else<div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach($packages as $p)<x-package-card :package="$p"/>@endforeach</div>@endif
    </div>
</section>
@if($others->isNotEmpty())
    <section aria-labelledby="more-title"><div class="container-x py-14">
        <h2 id="more-title" class="mb-8 text-center !font-sans">More to explore</h2>
        @include('partials.fr.tiles', ['items' => $others])
    </div></section>
@endif
@include('partials.fr.reviews', ['title' => ! empty($testimonials->first()?->{$reviewKey}) ? 'What travelers say about '.$item->name : null])
@if($faqs->isNotEmpty())@include('partials.fr.faqs', ['title' => $ownFaqs ? 'Questions about '.$item->name : 'Frequently Asked Questions'])@endif
@include('partials.fr.cta')
