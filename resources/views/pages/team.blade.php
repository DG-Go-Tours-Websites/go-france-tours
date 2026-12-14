@extends('layouts.app')
@section('flush_footer', '1')

@section('content')
@include('partials.fr.survey-hero', ['title' => $page->title, 'lead' => trim(strip_tags($content)), 'design' => 'hero-team'])

<section aria-label="Travel consultants">
    <ul class="container-x flex flex-wrap justify-center gap-6 py-14 lg:py-20">
        @foreach($members as $m)
            <li class="card w-full border border-gray-200 p-6 text-center sm:w-[calc(50%-.75rem)] lg:w-[calc(33.333%-1rem)]">
                @if($m->image)<x-picture :path="$m->image" :alt="$m->name" sizes="10rem" class="mx-auto size-40 rounded-full object-cover"/>
                @else<span class="mx-auto grid size-32 place-items-center rounded-full bg-brand-blue font-display text-3xl font-bold text-white" aria-hidden="true">{{ collect(explode(' ', $m->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('') }}</span>@endif
                <h2 class="ty-team-name mt-4">{{ $m->name }}</h2>
                @if($m->role)<p class="text-sm font-semibold text-brand-red">{{ $m->role }}</p>@endif
                <p class="ty-team-bio mt-3 text-sm text-ink-soft">{{ $m->bio }}</p>
                @if($m->profile)
                    <details class="mt-4 text-left text-sm">
                        <summary class="cursor-pointer text-center font-bold text-brand-red">Full profile</summary>
                        @foreach(preg_split('/\R{2,}/', trim($m->profile)) as $para)<p class="mt-3 text-ink-soft">{{ $para }}</p>@endforeach
                    </details>
                @endif
            </li>
        @endforeach
    </ul>
</section>

@include('partials.fr.counters')
@include('partials.fr.cta')
@endsection
