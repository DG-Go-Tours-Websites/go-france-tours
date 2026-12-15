@extends('layouts.app')
@section('flush_footer', '1')

@section('content')
@include('partials.fr.survey-hero', ['pill' => true, 'title' => 'Testimonials', 'lead' => 'See what travelers from around the world are saying about their France adventures with us.', 'design' => 'hero-testimonials'])
@include('partials.fr.reviews', ['testimonials' => $testimonials, 'variant' => 'profile'])
@include('partials.fr.counters')
@include('partials.fr.booking', ['peek' => true])
@include('partials.fr.partners')
@endsection
