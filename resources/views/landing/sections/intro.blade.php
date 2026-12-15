{{-- The three tour type pages: blue headline, the source's spacing, and the photo exactly as tall as the text and button
     beside it. Each entry: where the crop centres on the photo, the phone gap above the button, and (Coach Tours, as on the source)
     the headline's width and the cream background. --}}
@if($page->slug === 'why-us')
    @include('landing.sections.intro-why')
@else
@php
    $matched = [
        'tours/self-drive' => ['lg:object-[center_70%]', 'mt-11'],
        'tours/chauffeur-driven' => ['lg:object-[center_32%]', 'mt-6'],
        'tours/coach-tours' => ['lg:object-center', 'mt-6', 'lg:max-w-[23.75rem]', 'bg-brand-cream'],
    ][request()->path()] ?? null;
    $phoneCoach = $phoneCoach ?? false;
    // the source's phone page has a shorter paragraph than its desktop page
    $phoneText = $phoneCoach ? 'Discover France on a professionally organized coach tour with comfortable travel, expert guidance, and a well-paced itinerary.' : null;
@endphp
<section @class(['bg-brand-cream' => ! empty($s['flip']) && empty($s['plain']), $matched[3] ?? '']) aria-labelledby="s{{ $n }}">
    <div @class(['container-x grid items-center gap-10 py-14 lg:grid-cols-2 lg:py-20', 'max-sm:gap-5 max-sm:py-[45px]' => $phoneCoach])>
        @if(! empty($s['image']))
            <div @class(['lg:order-last' => ! empty($s['flip']), 'lg:relative lg:self-stretch' => $matched])>
                <x-picture :path="$s['image']" alt="" sizes="(min-width: 1024px) 50vw, 100vw" class="w-full rounded object-cover {{ $matched ? 'lg:absolute lg:inset-0 lg:h-full '.$matched[0] : '' }}"/>
            </div>
        @endif
        <div class="mobile-center">
            <h2 id="s{{ $n }}" class="ty-intro-title {{ $matched ? 'text-brand-blue '.($matched[2] ?? '') : '' }}">{{ $s['title'] }}</h2>
            @foreach(preg_split('/\n{2,}/', $s['text']) as $para)<p class="ty-intro-text {{ $matched ? 'mt-5 sm:mt-[30px]' : 'mt-4' }} {{ $phoneText ? 'max-sm:hidden' : '' }} text-ink-soft sm:text-lg">{{ $para }}</p>@endforeach
            @if($phoneText)<p class="ty-intro-text mt-5 text-ink-soft sm:hidden">{{ $phoneText }}</p>@endif
            @if(! empty($s['bullets']))
                <ul class="mt-5 space-y-2.5 text-left">
                    @foreach($s['bullets'] as $b)<li class="ty-intro-bullet flex gap-2.5"><x-icon name="check" class="mt-1 size-4 shrink-0 text-brand-red"/>{{ $b }}</li>@endforeach
                </ul>
            @endif
            @if(! empty($s['button']))<button type="button" class="btn btn-primary btn-cta {{ $matched ? $matched[1].' align-top sm:mt-[45px]' : 'mt-8' }}" @click="$store.modal.show()">{{ $s['button'] }}</button>@endif
        </div>
    </div>
</section>
@endif
