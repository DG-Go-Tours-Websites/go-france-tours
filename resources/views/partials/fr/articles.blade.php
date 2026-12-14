@php $articles = $posts ?? \App\Models\Post::published()->take(3)->get(); @endphp
@if($articles->isNotEmpty())
    {{-- Three across 30px apart (two on tablets), a swipe row on phones. --}}
    <section aria-labelledby="articles-title">
        <div class="container-x py-10 md:py-[90px]">
            <h2 id="articles-title" class="ty-articles-title text-center uppercase text-brand-blue">Our Articles</h2>
            <ul class="mt-[30px] flex snap-x snap-mandatory gap-2.5 overflow-x-auto pb-4 md:mt-[50px] md:grid md:grid-cols-2 md:items-start md:gap-[30px] md:overflow-visible lg:grid-cols-3">
                @foreach($articles as $post)<li class="flex w-[88%] self-start shrink-0 snap-center md:w-auto">@include('partials.fr.post-card', ['post' => $post])</li>@endforeach
            </ul>
        </div>
    </section>
@endif
