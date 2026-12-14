@extends('layouts.app')
@section('flush_footer', '1')

@section('content')
@include('partials.fr.survey-hero', ['title' => $page->title, 'lead' => 'We’re here to make your France journey smooth, inspiring, and truly unforgettable.', 'design' => 'hero-about'])
@include('partials.fr.ticker')
@include('partials.fr.trust')

<section>
    <div class="container-x grid items-center gap-10 py-14 lg:grid-cols-2 lg:py-20">
        <div class="mobile-center">
            <h2 class="ty-about-title">Our Story, Your Adventure</h2>
            <div class="ty-about-text prose-ggt mt-5 text-ink-soft sm:text-lg">{!! $content !!}</div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <x-design-picture name="about-1" alt="Travel in France" sizes="(min-width: 1024px) 25vw, 50vw" class="row-span-2 h-full w-full rounded object-cover"/>
            <x-design-picture name="about-2" alt="" sizes="(min-width: 1024px) 25vw, 50vw" class="w-full rounded object-cover"/>
            <x-design-picture name="about-3" alt="" sizes="(min-width: 1024px) 25vw, 50vw" class="w-full rounded object-cover"/>
        </div>
    </div>
</section>

<section class="bg-brand-cream" aria-labelledby="apart-title">
    <div class="container-x grid items-center gap-10 py-14 lg:grid-cols-2 lg:py-20">
        <x-design-picture name="about-apart" alt="" sizes="(min-width: 1024px) 50vw, 100vw" class="w-full rounded object-cover"/>
        <div class="mobile-center">
            <h2 id="apart-title" class="ty-apart-title">What Sets Us Apart</h2>
            <ul class="mt-7 space-y-6">
                @foreach([['Custom-Tailored Adventures', 'Whether you seek independence, luxury, or group fun, we create personalized tours for you.'],
                    ['Stress-Free Travel', 'From flights to activities, we handle all the details so you can fully enjoy your journey.'],
                    ['A Personal Touch', 'Every traveler is unique, and we go the extra mile to make sure your trip is just for you.']] as [$t, $x])
                    <li><h3 class="ty-apart-item-title">{{ $t }}</h3><p class="ty-apart-item-text mt-1 text-ink-soft">{{ $x }}</p></li>
                @endforeach
            </ul>
            <button type="button" class="btn btn-primary mt-8" @click="$store.modal.show()">Get a Quote</button>
        </div>
    </div>
</section>

<section aria-labelledby="story-title">
    <div class="container-x grid items-center gap-10 py-14 lg:grid-cols-2 lg:py-20">
        <div class="mobile-center">
            <h2 id="story-title" class="ty-story-title">Our Story</h2>
            <p class="ty-story-text mt-5 text-ink-soft sm:text-lg"><strong>Go France Tours</strong> was born from a passion for travel and a deep appreciation for France’s culture, landscapes, and way of life. What began as sharing local insight grew into a trusted travel company helping travelers experience France with ease and confidence.</p>
            <p class="ty-story-text mt-4 text-ink-soft sm:text-lg">Over time, we learned that the best trips balance freedom with thoughtful planning. That’s why our journeys are built around flexibility, expert design, and dependable support — creating authentic France experiences without the stress.</p>
        </div>
        <x-design-picture name="about-story" alt="" sizes="(min-width: 1024px) 50vw, 100vw" class="w-full rounded object-cover"/>
    </div>
</section>

@include('partials.fr.why')
@include('partials.fr.reviews')
@include('partials.fr.counters')
@include('partials.fr.booking')
@include('partials.fr.partners')
@include('partials.fr.articles')
@include('partials.fr.cta')
@endsection
