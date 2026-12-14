@php $articles = $posts ?? \App\Models\Post::published()->take(3)->get(); @endphp
@if($articles->isNotEmpty())
    {{-- Three across 30px apart (two on tablets), a swipe row on phones. --}}
    <section aria-labelledby="articles-title">
        <div class="container-x py-10 md:py-[90px]" x-data="autoSlide(5000)">
            <h2 id="articles-title" class="ty-articles-title text-center uppercase text-brand-blue">Our Articles</h2>
            <div class="relative">
            <ul x-ref="row" class="mt-[30px] flex [scrollbar-width:none] snap-x snap-mandatory gap-2.5 overflow-x-auto pb-4 md:mt-[50px] md:grid md:grid-cols-2 md:items-start md:gap-[30px] md:overflow-visible lg:grid-cols-3">
                @foreach($articles as $post)<li class="flex w-full self-start sm:w-[88%] shrink-0 snap-center md:w-auto">@include('partials.fr.post-card', ['post' => $post])</li>@endforeach
            </ul>
            @foreach([-1 => ['Previous article', 'left-0', 'm15 5-7 7 7 7'], 1 => ['Next article', 'right-0', 'm9 5 7 7-7 7']] as $dir => [$label, $side, $path])
                <button type="button" class="absolute top-[245px] {{ $side }} grid h-10 w-8 place-items-center bg-ink/40 text-white sm:hidden" aria-label="{{ $label }}" @click="move({{ $dir }}, true)">
                    <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="{{ $path }}"/></svg></button>
            @endforeach
            </div>
        </div>
    </section>
@endif
