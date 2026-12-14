@extends('layouts.app')
@section('flush_footer', '1')
@if($page->slug === 'why-us') @section('solid_header', '1') @endif

{{-- Landing pages copied from gofrancetours.com (tour type pages, the six campaign pages, Why Us). Content lives in
     pages.data.sections (seeded from database/seeders/data/source/landings/*.php); one partial per section type. --}}
@section('content')
    @foreach($sections as $n => $s)
        @includeIf('landing.sections.'.($s['type'] ?? 'missing'), ['s' => $s, 'n' => $n])
    @endforeach
    @if(! empty($extraFaqs))@include('partials.fr.faqs', ['faqs' => $extraFaqs, 'title' => 'Questions about '.$page->title])@endif
@endsection
