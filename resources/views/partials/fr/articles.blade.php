@php $articles = $posts ?? \App\Models\Post::published()->take(3)->get(); @endphp
@if($articles->isNotEmpty())
    <section aria-labelledby="articles-title">
        <div class="container-x py-14 lg:py-20">
            <h2 id="articles-title" class="ty-articles-title text-center uppercase text-brand-blue">Our Articles</h2>
            <ul class="mt-9 grid gap-6 md:grid-cols-3">
                @foreach($articles as $post)<li class="flex">@include('partials.fr.post-card', ['post' => $post])</li>@endforeach
            </ul>
        </div>
    </section>
@endif
