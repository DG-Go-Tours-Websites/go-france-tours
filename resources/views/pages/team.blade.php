@extends('layouts.app')
@section('flush_footer', '1')
@section('solid_header', '1')

{{-- Measured on gofrancetours.com/meet-our-team: cream header, hero with survey, cards with a Facebook button and
     "See More", which opens that person's popup; then the counters band. --}}
@section('content')
@include('partials.fr.survey-hero', ['pill' => true, 'banner' => true, 'roomy' => true, 'title' => $page->title, 'lead' => trim(strip_tags($content)), 'design' => 'hero-team'])

<section aria-label="Travel consultants">
    <div class="container-x py-[65px] lg:py-[110px]">
    <ul class="grid gap-10 px-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($members as $m)
            <li class="flex flex-col bg-white shadow-[0_15px_25px_-5px_rgba(0,0,0,0.15)]" x-data>
                @if($m->image)<x-picture :path="$m->image" :alt="$m->name" sizes="(min-width: 1024px) 25vw, (min-width: 640px) 50vw, 100vw" class="h-[230px] w-full object-cover sm:h-[200px]"/>
                @else<span class="grid h-[230px] w-full place-items-center bg-brand-blue font-display text-4xl font-bold text-white sm:h-[200px]" aria-hidden="true">{{ collect(explode(' ', $m->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('') }}</span>@endif
                <div class="flex flex-1 flex-col px-5 pb-5 pt-10">
                    <h2 class="ty-team-name uppercase text-brand-blue">{{ $m->name }}</h2>
                    @if($m->role)<p class="sr-only">{{ $m->role }}</p>@endif
                    <p class="ty-team-bio mt-10 line-clamp-3 text-brand-blue sm:mt-5">{{ $m->bio }}</p>
                    <div class="mt-auto flex items-end justify-between pt-12">
                        @if($m->facebook_url)
                            <a href="{{ $m->facebook_url }}" target="_blank" rel="noopener" class="grid size-10 place-items-center rounded-full bg-brand-blue text-white hover:bg-brand-navy-dark" aria-label="Facebook">
                                <svg class="size-5 fill-current" viewBox="0 0 512 512" aria-hidden="true"><path d="M504 256C504 119 393 8 256 8S8 119 8 256c0 123.8 90.7 226.4 209.3 245V327.7h-63V256h63v-54.6c0-62.2 37-96.5 93.7-96.5 27.1 0 55.5 4.8 55.5 4.8v61h-31.3c-30.8 0-40.4 19.1-40.4 38.8V256h68.8l-11 71.7h-57.8V501C413.3 482.4 504 379.8 504 256z"/></svg>
                            </a>
                        @endif
                        <button type="button" class="btn btn-primary ml-auto min-h-[39px] w-[7.25rem] rounded-none !px-0 !py-1 !text-[.9375rem] !font-medium" aria-haspopup="dialog" aria-label="See more about {{ $m->name }}" @click="$refs.popup.showModal()">See More</button>
                    </div>
                </div>

                {{-- The popup: name bar, square photo, text beside it (below it on phones). Esc, the cross or a click outside closes it. --}}
                <dialog x-ref="popup" class="m-auto w-full max-w-full bg-white p-0 text-left backdrop:bg-black/80 sm:max-w-[40rem]" aria-labelledby="team-{{ $m->id }}" @click="$event.target === $el && $el.close()">
                    <div class="relative bg-brand-blue px-12 py-[17px] text-center text-white">
                        <p id="team-{{ $m->id }}" class="text-[1.375rem] font-bold leading-7">{{ $m->name }}</p>
                        <button type="button" class="absolute right-3 top-3 grid size-8 cursor-pointer place-items-center text-2xl leading-none" aria-label="Close" @click="$refs.popup.close()">&times;</button>
                    </div>
                    <div @class(['grid items-center gap-[30px] p-[30px] sm:gap-5', 'sm:grid-cols-2' => $m->image])>
                        @if($m->image)<x-picture :path="$m->image" :alt="$m->name" sizes="(min-width: 640px) 280px, 85vw" class="aspect-square w-full object-cover"/>@endif
                        <div class="font-tight space-y-3 text-lg leading-[1.4] text-brand-blue max-sm:px-5 max-sm:pb-5 sm:pb-[14px]">
                            @foreach(array_filter(preg_split('/\R{2,}/', trim((string) ($m->profile ?: $m->bio)))) as $para)<p>{{ $para }}</p>@endforeach
                        </div>
                    </div>
                </dialog>
            </li>
        @endforeach
    </ul>
    </div>
</section>

@include('partials.fr.counters', ['padding' => 'py-[45px] md:pb-[120px] md:pt-[140px]'])
@endsection
