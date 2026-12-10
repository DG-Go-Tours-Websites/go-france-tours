{{-- Photo hero with the survey, used at the top of the home, tour type, campaign and inner pages.
     $title = H1, $accent = red box under it, $sub = line above the survey, $photo = media path or $design = file in
     public/images/france, $badge = review line under the survey, $stats = the three figures over the H1, $noSurvey = title and lead only. --}}
<section class="relative isolate overflow-hidden bg-brand-navy-dark text-white">
    <div class="absolute inset-0 -z-10">
        @if(! empty($photo))
            <x-picture :path="$photo" alt="" sizes="100vw" :priority="true" class="h-full w-full object-cover"/>
        @else
            <x-design-picture :name="$design ?? 'home-hero'" :priority="true" class="h-full w-full object-cover"/>
        @endif
        <div class="absolute inset-0 bg-ink/45"></div>
    </div>
    <div class="container-x flex flex-col items-center pb-12 pt-28 text-center lg:pt-32">
        @if(! empty($stats))
            <ul class="ty-hero-stats mb-4 flex flex-wrap justify-center divide-x divide-white/50 text-[0.7rem] font-medium uppercase sm:text-sm">
                <li class="flex items-center gap-2 px-3"><x-icon name="pin" class="size-4"/>120 France Locations</li>
                <li class="flex items-center gap-2 px-3"><x-icon name="car" class="size-4"/>89 Private Tours</li>
                <li class="flex items-center gap-2 px-3"><x-icon name="user" class="size-4"/>15 Professional Guides</li>
            </ul>
        @endif
        <h1 class="ty-hero-title max-w-4xl uppercase">{{ $title }}</h1>
        @if(! empty($accent))<p class="ty-hero-accent mt-4 rounded-md bg-brand-red px-4 py-1.5 font-display text-xl font-bold uppercase sm:text-[1.75rem]">{{ $accent }}</p>@endif
        @if(! empty($lead))<p class="ty-hero-lead mx-auto mt-4 max-w-2xl text-base text-white/95 sm:text-lg">{{ $lead }}</p>@endif
        @if(empty($noSurvey))
        <p class="ty-hero-sub mx-auto mt-4 max-w-md text-base font-bold tracking-wide sm:text-lg">{{ $sub ?? 'Complete the Survey Below for Exclusive Access to Our Top Package Deals' }}</p>
        <div class="mt-5 w-full max-w-[42.5rem] text-left">
            <x-hero-survey/>
        </div>
        @endif
        @if(! empty($badge) && ($site['google_rating_enabled'] ?? '0') === '1')
            <p class="ty-hero-badge mt-5 inline-flex flex-wrap items-center justify-center gap-2 rounded-full bg-ink/45 px-4 py-2 text-xs font-bold sm:text-sm">
                <x-five-stars/> {{ $badge }}</p>
        @endif
    </div>
</section>
