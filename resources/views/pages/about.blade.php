@extends('layouts.app')
@section('flush_footer', '1')

@section('content')
@include('partials.fr.survey-hero', ['pill' => true, 'title' => $page->title, 'lead' => 'We’re here to make your France journey smooth, inspiring, and truly unforgettable.', 'design' => 'hero-about'])
@include('partials.fr.ticker')
@include('partials.fr.trust')

<section class="bg-brand-cream">
    <div class="container-x grid gap-[30px] py-[45px] lg:grid-cols-[570fr_605fr] lg:items-start lg:gap-x-[8.9%] lg:pb-[132px] lg:pt-[90px]">
        {{-- The source's collage (percentages of its 570 x 672 box); phones show the first photo only --}}
        <div class="relative sm:mx-auto sm:aspect-[570/672] sm:w-full sm:max-w-[570px] lg:max-w-none">
            <div class="h-[200px] sm:absolute sm:left-0 sm:top-0 sm:h-[88.39%] sm:w-[42.11%]">
                <x-design-picture name="about-1" alt="Travel in France" sizes="(min-width: 1024px) 20vw, (min-width: 640px) 240px, 100vw" class="h-full w-full object-cover"/>
            </div>
            <div class="hidden sm:absolute sm:left-[43.86%] sm:top-0 sm:block sm:h-[71.28%] sm:w-[46.49%]">
                <x-design-picture name="about-2" alt="" sizes="(min-width: 1024px) 22vw, 265px" class="h-full w-full object-cover"/>
            </div>
            <div class="hidden sm:absolute sm:left-[43.86%] sm:top-[72.62%] sm:block sm:h-[27.38%] sm:w-[56.14%]">
                <x-design-picture name="about-3" alt="" sizes="(min-width: 1024px) 26vw, 320px" class="h-full w-full object-cover"/>
            </div>
        </div>
        <div class="mobile-center lg:max-w-[90%]">
            <h2 class="ty-about-title text-brand-blue">Our Story,<br> Your Adventure</h2>
            <div class="ty-about-text prose-ggt mt-5 text-ink-soft sm:text-lg">{!! $content !!}</div>
        </div>
    </div>
</section>

<section class="py-14 lg:py-[5.625rem]" aria-labelledby="apart-title">
    <div class="grid grid-cols-1 gap-0.5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="relative isolate flex min-h-64 items-center justify-center p-8">
            <x-design-picture name="about-apart" alt="" sizes="(min-width: 1024px) 25vw, 100vw" class="absolute inset-0 -z-10 h-full w-full object-cover"/>
            <div class="absolute inset-0 -z-10 bg-ink/50"></div>
            <h2 id="apart-title" class="ty-apart-title max-w-[8ch] text-white max-lg:text-center">What Sets Us Apart</h2>
        </div>
        {{-- Phones: a looping slider with the next card peeking in; from 640px the wrappers vanish into the grid. --}}
        <div class="min-w-0 sm:contents" data-loop-carousel="(max-width: 39.99rem)" data-dot-label="reason" role="group" aria-label="What sets us apart">
        <div class="peek-viewport peek-apart sm:contents" data-loop-view>
        <div class="peek-track sm:contents" data-loop-track>
        @foreach([['Custom-Tailored Adventures', 'Personalized France journeys designed around your travel style — self-drive, chauffeur-driven, or coach.'],
            ['Stress-Free Travel', 'Every detail handled, from routes and accommodations to experiences, so you can travel with ease.'],
            ['A Personal Touch', 'Each trip is thoughtfully planned to match your pace, interests, and preferences.']] as [$t, $x])
            <div class="flex flex-col items-center bg-brand-blue px-8 py-12 text-center text-white">
                <h3 class="ty-apart-item-title max-w-[14ch]">{{ $t }}</h3>
                <p class="ty-apart-item-text mt-4 max-w-xs text-white/95">{{ $x }}</p>
                <button type="button" class="btn btn-primary btn-cta mt-6 !w-[14.9375rem]" @click="$store.modal.show()">Get Quote Now!</button>
            </div>
        @endforeach
        </div>
        </div>
        <div class="peek-dots" data-dots></div>
        </div>
    </div>
</section>

<section aria-labelledby="story-title">
    <div class="container-x grid items-center gap-12 py-14 lg:grid-cols-2 lg:py-20">
        <div class="mobile-center">
            <h2 id="story-title" class="ty-story-title text-brand-blue">Our Story</h2>
            <p class="ty-story-text mt-5 text-ink-soft sm:text-lg"><strong>Go France Tours</strong> was born from a passion for travel and a deep appreciation for France’s culture, landscapes, and way of life. What began as sharing local insight grew into a trusted travel company helping travelers experience France with ease and confidence.</p>
            <p class="ty-story-text mt-4 text-ink-soft sm:text-lg">Over time, we learned that the best trips balance freedom with thoughtful planning. That’s why our journeys are built around flexibility, expert design, and dependable support — creating authentic France experiences without the stress.</p>
        </div>
        <x-design-picture name="about-story" alt="" sizes="(min-width: 1024px) 50vw, 100vw" class="w-full object-cover pr-0 shadow-[0.75rem_0.75rem_0_var(--color-brand-navy-dark)]"/>
    </div>
</section>

<div class="max-sm:hidden">
    @include('partials.fr.why')
</div>
@include('partials.fr.reviews', ['variant' => 'plain', 'backdrop' => true])
@include('partials.fr.counters', ['start' => 'Start', 'buttonClass' => '!w-[17.1875rem] !min-h-[3.25rem] !text-[1.375rem] !py-2'])
@include('partials.fr.booking', ['peek' => true])
@include('partials.fr.partners')
@include('partials.fr.articles')
@endsection
