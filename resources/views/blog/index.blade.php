@extends('layouts.app')
@section('flush_footer', '1')

@section('content')
@include('partials.fr.survey-hero', ['pill' => true, 'title' => 'Blogs', 'lead' => 'Explore travel tips, destination guides, and inspiration for your France adventure.', 'design' => 'hero-blog'])

<section aria-label="Articles">
    <ul class="container-x grid gap-6 py-14 sm:grid-cols-2 lg:grid-cols-3 lg:py-20">
        @foreach($posts as $post)<li class="flex">@include('partials.fr.post-card', ['post' => $post])</li>@endforeach
    </ul>
    @if($posts->hasPages())<div class="container-x pb-10">{{ $posts->links() }}</div>@endif
</section>

@include('partials.fr.counters')
@include('partials.fr.reviews', ['variant' => 'plain', 'backdrop' => true, 'full' => true])
@include('partials.fr.booking')
@include('partials.fr.partners')
@endsection
