@extends('layouts.app')
@section('flush_footer', '1')
{{-- Only used for a tour type without its own page (the three copied ones render landing/show). --}}
@section('content')
@include('partials.fr.survey-hero', ['title' => $type->name.' Tours', 'accent' => 'Trip to France', 'photo' => $type->image])
<section class="bg-brand-cream" aria-label="About {{ $type->name }}">
    <div class="container-x py-14">
        <div class="prose-ggt mx-auto">{!! $type->description !!}</div>
        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach($packages as $p)<x-package-card :package="$p" heading="h2"/>@endforeach</div>
    </div>
</section>
@if($faqs->isNotEmpty())@include('partials.fr.faqs', ['title' => $ownFaqs ? 'Questions about '.$type->name : 'Frequently Asked Questions'])@endif
@include('partials.fr.story-tail')
@endsection
