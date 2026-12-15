@extends('layouts.app')
@section('flush_footer', '1')

@section('content')
@include('partials.fr.survey-hero', ['pill' => true, 'title' => 'Frequently Asked Questions', 'lead' => 'We’re here to make your journey through France smooth, well-planned, and enjoyable from start to finish.', 'design' => 'hero-faqs'])

<section class="bg-brand-cream" aria-label="Questions and answers">
    <div class="container-x py-14 lg:py-20">
        @php $number = 0; @endphp
        @foreach($faqs->groupBy(fn ($f) => $f->group ?: 'General Information') as $group => $items)
            <h2 class="ty-faq-group mb-4 uppercase text-ink-soft {{ $loop->first ? '' : 'mt-10' }}">{{ $group }}</h2>
            <div class="space-y-3">
                @foreach($items as $f)@php $number++; @endphp<x-faq-item :question="$number.'. '.$f->question" :open="$number === 1" boxed><p>{!! nl2br(e($f->answer)) !!}</p></x-faq-item>@endforeach
            </div>
        @endforeach
    </div>
</section>

@include('partials.fr.counters')
@include('partials.fr.booking', ['peek' => true])
@include('partials.fr.reviews')
@include('partials.fr.partners')
@include('partials.fr.articles')
@endsection
