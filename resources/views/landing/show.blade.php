@extends('layouts.app')
@section('flush_footer', '1')
@if($page->slug === 'why-us') @section('solid_header', '1') @endif

@if($page->key === 'tour-coach-tours') @section('phone_cream_header', '1') @endif

{{-- Landing pages copied from gofrancetours.com (tour type pages, the six campaign pages, Why Us). Content lives in
     pages.data.sections (seeded from database/seeders/data/source/landings/*.php); one partial per section type. --}}
@section('content')
    {{-- Phones: the tour type pages leave some sections out. Coach Tours follows the source's phone page throughout
         ($phoneCoach, read by the section partials). --}}
    @php
        $phoneCoach = $page->key === 'tour-coach-tours';
        $phoneHidden = match ($page->key) {
            'tour-self-drive', 'tour-chauffeur-driven' => ['ticker', 'trust', 'articles'],
            'tour-coach-tours' => ['ticker', 'trust', 'features', 'articles'],
            default => [],
        };
    @endphp
    @foreach($sections as $n => $s)
        @if(in_array($s['type'] ?? null, $phoneHidden, true))
            <div class="max-sm:hidden">@include('landing.sections.'.$s['type'], ['s' => $s, 'n' => $n])</div>
        @else
            @includeIf('landing.sections.'.($s['type'] ?? 'missing'), ['s' => $s, 'n' => $n])
        @endif
    @endforeach
    @if(! empty($extraFaqs))@include('partials.fr.faqs', ['faqs' => $extraFaqs, 'title' => 'Questions about '.$page->title])@endif
@endsection
