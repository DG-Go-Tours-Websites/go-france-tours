@extends('layouts.app')
@section('flush_footer', '1')
@section('content')
@include('partials.fr.survey-hero', ['title' => 'Destinations in France', 'design' => 'hero-packages'])
<section aria-label="All destinations"><div class="container-x py-14">@include('partials.fr.tiles', ['items' => $destinations, 'itemRoute' => 'destinations.show'])</div></section>
@include('partials.fr.reviews')
@include('partials.fr.cta')
@endsection
