{{-- Photo hero with the survey, used at the top of the home, tour type, campaign and inner pages.
     $title = H1, $accent = red box under it, $sub = line above the survey, $photo = media path or $design = file in
     public/images/france, $badge = review line under the survey, $stats = the three figures over the H1, $noSurvey = title and lead only,
     $pill = the line above the survey in a red label (information pages),
     $banner = Why Us: the source's spacing under its solid header, a capitalised lead and a 600px red label,
     $roomy = Meet Our Team: the same with the source's deeper phone spacing,
     $campaign = the page name on the six campaign pages: serif headline with it in italics, figures under the survey.
     $phoneCoach = Coach Tours on phones: room for the solid header, no review line. $phonePad = Contact: the title sits lower, $phoneLead = its own phone wording. --}}
@php $home = ! empty($stats); $phoneCoach = $phoneCoach ?? false; @endphp
<section class="relative isolate overflow-hidden bg-brand-navy-dark text-white">
    <div class="absolute inset-0 -z-10">
        @if(! empty($photo))
            <x-picture :path="$photo" alt="" sizes="100vw" :priority="true" class="h-full w-full object-cover"/>
        @else
            <x-design-picture :name="$design ?? 'home-hero'" :priority="true" class="h-full w-full object-cover"/>
        @endif
        <div class="absolute inset-0 bg-ink/45"></div>
    </div>
    <div @class(['container-x flex flex-col items-center text-center', 'lg:pb-[60px] lg:pt-[60px]' => ! empty($banner), 'pb-[30px] pt-[30px]' => ! empty($banner) && empty($roomy), 'py-[60px]' => ! empty($roomy), 'pb-12 pt-28 lg:pt-32' => empty($banner), 'max-sm:!pb-5' => $home, 'max-sm:!pb-[72px] max-sm:!pt-[126px]' => $phoneCoach && empty($phonePad), 'max-sm:!pb-[87px] max-sm:!pt-[179px]' => $phoneCoach && ! empty($phonePad), 'max-sm:!pb-[68px]' => ! empty($banner) && empty($roomy)])>
        @if(! empty($stats))
            <ul class="ty-hero-stats mb-4 max-sm:hidden flex flex-wrap justify-center divide-x divide-white/50 text-[0.7rem] font-medium uppercase sm:text-sm">
                <li class="flex items-center gap-2 px-3"><x-icon name="pin" class="size-4"/>120 France Locations</li>
                <li class="flex items-center gap-2 px-3"><x-icon name="car" class="size-4"/>89 Private Tours</li>
                <li class="flex items-center gap-2 px-3"><x-icon name="user" class="size-4"/>15 Professional Guides</li>
            </ul>
        @endif
        @if(! empty($campaign))
            <h1 class="ty-hero-title max-w-2xl !font-serif !font-medium">{!! preg_replace('/('.preg_quote(e($campaign), '/').')/i', '<em>$1</em>', e($title)) !!}</h1>
        @else
            <h1 class="ty-hero-title max-w-4xl uppercase">{{ $title }}</h1>
        @endif
        @if(! empty($accent))<p class="ty-hero-accent mt-4 {{ $home ? 'max-sm:mt-2.5 max-sm:w-full max-sm:max-w-[18rem]' : '' }} rounded-md bg-brand-red px-4 py-1.5 font-display text-xl font-bold uppercase sm:text-[1.75rem]">{{ $accent }}</p>@endif
        @if(! empty($lead))<p @class(['ty-hero-lead mx-auto max-w-2xl text-base text-white/95 sm:text-lg', 'mt-[10px] capitalize lg:mt-[15px]' => ! empty($banner), 'mt-4' => empty($banner)])>@if(! empty($phoneLead))<span class="sm:hidden">{{ $phoneLead }}</span><span class="max-sm:hidden">{{ $lead }}</span>@else{{ $lead }}@endif</p>@endif
        @if(! empty($campaign))
        <div class="mt-5 w-full max-w-[42.5rem] text-left">
            @if(! empty($badge) && ($site['google_rating_enabled'] ?? '0') === '1')
                <p class="ty-hero-badge mb-2 flex items-center justify-center gap-2 text-sm font-bold"><x-five-stars/> {{ $badge }}</p>
            @endif
            <x-hero-survey/>
            <ul class="mt-3 flex flex-wrap justify-center gap-x-6 gap-y-1 text-sm font-semibold">
                <li class="flex items-center gap-2"><x-icon name="pin" class="size-4"/>120 Locations</li>
                <li class="flex items-center gap-2"><x-icon name="car" class="size-4"/>Private Tours</li>
                <li class="flex items-center gap-2"><x-icon name="user" class="size-4"/>Professional Guides</li>
            </ul>
        </div>
        <div class="mt-6 w-full">@include('partials.fr.badges')</div>
        @elseif(empty($noSurvey))
        <p @class(['ty-hero-sub mx-auto text-base font-bold tracking-wide sm:text-lg', 'mt-4' => empty($banner), (empty($roomy) ? 'mt-[15px]' : 'mt-[30px]').' w-full max-w-[37.5rem] rounded-[10px] bg-brand-red px-[5px] py-[10px] uppercase sm:px-[60px] lg:mt-[29px]' => ! empty($banner), 'max-w-lg rounded-md bg-brand-red px-6 py-2 uppercase' => ! empty($pill) && empty($banner), 'max-w-md' => empty($pill), 'max-sm:capitalize max-sm:!max-w-none max-sm:!tracking-[1px]' => $home])>{{ $sub ?? 'Complete the Survey Below for Exclusive Access to Our Top Package Deals' }}</p>
        <div @class(['mt-5 w-full max-w-[42.5rem] text-left', 'sm:min-h-[300px]' => ! empty($banner), 'max-sm:[&_#quote]:border-y-0' => ! empty($banner) && empty($roomy)])>
            <x-hero-survey/>
        </div>
        @endif
        @if(empty($campaign) && ! empty($badge) && ($site['google_rating_enabled'] ?? '0') === '1')
            <p class="ty-hero-badge mt-5 {{ $phoneCoach ? 'max-sm:!hidden' : '' }} {{ $home ? 'max-sm:mt-0 max-sm:w-[21.25rem] max-sm:max-w-full' : '' }} inline-flex flex-wrap items-center justify-center gap-2 rounded-full bg-ink/45 px-4 py-2 text-xs font-bold sm:text-sm">
                <x-five-stars/> {{ $badge }}</p>
        @endif
    </div>
</section>
