@extends('layouts.app')
@section('flush_footer', '1')
@section('content')
@include('partials.fr.survey-hero', ['title' => 'Travel Styles', 'design' => 'hero-packages'])
<section aria-label="All travel styles"><div class="container-x py-14">@include('partials.fr.tiles', ['items' => $styles, 'itemRoute' => 'travel-styles.show'])</div></section>
@include('partials.fr.reviews')
@include('partials.fr.cta')
@endsection
