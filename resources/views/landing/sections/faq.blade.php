<section aria-labelledby="s{{ $n }}">
    <div class="container-x grid items-start gap-8 py-14 lg:grid-cols-[2fr_3fr] lg:py-20">
        <div class="mobile-center">
            <h2 id="s{{ $n }}" class="ty-faqs-title text-brand-blue">{{ $s['title'] }}</h2>
            <p class="ty-faqs-lead mt-4 text-ink-soft">{{ $s['text'] }}</p>
        </div>
        <div class="space-y-3">
            @foreach($s['items'] as $f)<x-faq-item :question="$f['q']"><p>{{ $f['a'] }}</p></x-faq-item>@endforeach
        </div>
    </div>
</section>
