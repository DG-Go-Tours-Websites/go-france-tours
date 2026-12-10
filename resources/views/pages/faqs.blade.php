@extends('layouts.app')
@section('flush_footer', '1')

@section('content')
@include('partials.fr.survey-hero', ['title' => 'Frequently Asked Questions', 'lead' => 'We’re here to make your journey through France smooth, well-planned, and enjoyable from start to finish.', 'design' => 'hero-faqs'])

<section aria-label="Questions and answers">
    <div class="container-x max-w-4xl py-14 lg:py-20">
        @foreach($faqs->groupBy(fn ($f) => $f->group ?: 'General Information') as $group => $items)
            <h2 class="ty-faq-group mb-4 {{ $loop->first ? '' : 'mt-10' }}">{{ $group }}</h2>
            <div class="space-y-3">
                @foreach($items as $f)<x-faq-item :question="$f->question"><p>{!! nl2br(e($f->answer)) !!}</p></x-faq-item>@endforeach
            </div>
        @endforeach
    </div>
</section>

@include('partials.fr.counters')
@include('partials.fr.booking')
@include('partials.fr.reviews')
@include('partials.fr.partners')
@include('partials.fr.articles')
@include('partials.fr.cta')
@endsection
