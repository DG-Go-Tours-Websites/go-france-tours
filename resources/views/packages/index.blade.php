@extends('layouts.app')
@section('flush_footer', '1')

{{-- Packages page of gofrancetours.com: photo title, filter sidebar, three cards a row, nine at a time.
     ?type= ?destination= ?max= narrow the list on the server; the boxes narrow what is shown, in the browser. --}}
@section('content')
@include('partials.fr.survey-hero', ['noSurvey' => true, 'title' => 'France’s Best Tours, Built for You', 'lead' => 'Have questions or need help planning your trip? Our team is here to assist you every step of the way.', 'design' => 'hero-packages'])

<section aria-labelledby="list-title">
    <div class="container-x py-12 lg:py-16">
        <h2 id="list-title" class="ty-list-title">Your Dream Trip to France Starts Here</h2>
        <p class="ty-list-lead mt-4 text-ink-soft">Explore France’s most iconic routes, tailored for American and Canadian travellers seeking comfort, rich culture, and breathtaking natural scenery. Enjoy carefully curated itineraries, trusted accommodations, and seamless planning—everything needed for a remarkable French journey.</p>
        @if($type || $dest || $max)
            <p class="mt-4 text-sm font-semibold">Showing {{ collect([$type?->name, $dest?->name, $max ? 'up to $'.number_format($max) : null])->filter()->join(', ') }} packages. <a class="text-brand-link underline" href="{{ route('packages.index') }}">View all packages</a></p>
        @endif

        @if($packages->isEmpty())
            <div class="card mt-8 border border-gray-200 p-8 text-center">
                <p class="text-lg font-bold">No packages match those filters yet.</p>
                <button type="button" class="btn btn-primary mt-4" @click="$store.modal.show()">Ask for a custom quote</button>
            </div>
        @else
            <div class="mt-8 grid items-start gap-8 lg:grid-cols-[16rem_1fr]" x-data="packageFilter">
                <form class="space-y-5" aria-label="Filter packages" @submit.prevent>
                    <fieldset class="card border border-gray-200 p-4">
                        <legend class="sr-only">Tour Type</legend>
                        <p class="mb-3 font-bold" aria-hidden="true">Tour Type</p>
                        @foreach($packages->groupBy(fn ($p) => $p->tourType->name)->sortKeys() as $name => $group)
                            <label class="flex items-center gap-2 py-1 text-sm"><input type="checkbox" class="size-4 accent-brand-red" value="{{ $group->first()->tourType->slug }}" x-model="types" @change="limit = 9"> {{ $name }} <span class="text-ink-soft">{{ $group->count() }}</span></label>
                        @endforeach
                    </fieldset>
                    <fieldset class="card border border-gray-200 p-4">
                        <legend class="sr-only">Price Range</legend>
                        <p class="mb-3 font-bold" aria-hidden="true">Price Range</p>
                        <div class="grid max-lg:grid-cols-3">
                            @foreach($packages->whereNotNull('price_from')->groupBy('price_from')->sortKeys() as $price => $group)
                                <label class="flex items-center gap-2 py-1 text-sm"><input type="checkbox" class="size-4 accent-brand-red" value="{{ (int) $price }}" x-model="prices" @change="limit = 9"> ${{ number_format($price) }} <span class="text-ink-soft">{{ $group->count() }}</span></label>
                            @endforeach
                        </div>
                    </fieldset>
                </form>
                <div>
                    <p class="sr-only" role="status" x-text="'Showing ' + Math.min(limit, matches) + ' of ' + matches + ' packages'"></p>
                    <ul class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3" x-ref="list">
                        @foreach($packages as $p)
                            <li class="card flex flex-col border border-gray-200" data-type="{{ $p->tourType->slug }}" data-price="{{ (int) $p->price_from }}">
                                <a href="{{ $p->url() }}" tabindex="-1" aria-hidden="true"><x-picture :path="$p->coverPath()" alt="" sizes="(min-width: 1280px) 24rem, (min-width: 640px) 45vw, 100vw" class="h-[240px] w-full object-cover md:h-[200px]"/></a>
                                <div class="flex flex-1 flex-col p-4">
                                    <h3 class="ty-card-title font-bold leading-snug text-brand-blue"><a href="{{ $p->url() }}" class="hover:text-brand-red">{{ $p->title }}</a></h3>
                                    @if($p->review_count)<p class="ty-card-reviews mt-2 flex items-center gap-2 text-xs text-ink-soft"><x-five-stars/> ({{ $p->review_count }} reviews)</p>@endif
                                    <p class="mt-3 flex items-baseline gap-3">
                                        @if($p->hasSale())<span class="ty-card-was text-sm text-ink-soft line-through">${{ number_format($p->price_was) }}</span>@endif
                                        <span class="ty-card-price font-tight text-2xl font-bold">{{ $p->price_from ? '$'.number_format($p->price_from) : 'Price on request' }}</span>
                                    </p>
                                    <p class="mt-3 line-clamp-4 text-sm text-ink-soft">{{ $p->summary }}</p>
                                    <div class="mt-auto pt-4">
                                        <a href="{{ $p->url() }}" class="ty-card-more text-sm font-bold text-brand-red hover:underline" aria-label="View details: {{ $p->title }}">View Details</a>
                                        <button type="button" class="btn btn-primary btn-cta mx-auto mt-3 !w-[17.8125rem] rounded-none !font-normal uppercase" data-title="Get a quote: {{ $p->title }}"
                                                @click="$store.modal.show({form:'package_quote', packageId: {{ $p->id }}, ...$el.dataset})">Get Quote Now!</button>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-8 text-center font-bold" x-cloak x-show="matches === 0">No packages match those boxes.</p>
                    <div class="mt-8 text-center" x-cloak x-show="matches > limit">
                        <button type="button" class="btn btn-primary w-[15.5625rem] max-w-full rounded-none !px-4 !py-1 !text-xl !font-medium" @click="limit += 9">Load More Packages</button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
