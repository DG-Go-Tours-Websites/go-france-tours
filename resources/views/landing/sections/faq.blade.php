<section aria-labelledby="s{{ $n }}">
    <div class="container-x max-w-4xl py-14 lg:py-20">
        <h2 id="s{{ $n }}" class="ty-faqs-title text-center">{{ $s['title'] }}</h2>
        <p class="ty-faqs-lead mt-4 text-center text-ink-soft">{{ $s['text'] }}</p>
        <div class="mt-9 space-y-3">
            @foreach($s['items'] as $f)<x-faq-item :question="$f['q']"><p>{{ $f['a'] }}</p></x-faq-item>@endforeach
        </div>
    </div>
</section>
