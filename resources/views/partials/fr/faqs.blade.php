<section aria-labelledby="faq-title">
    <div class="container-x max-w-4xl py-14">
        <h2 id="faq-title" class="ty-faqs-title text-center">{{ $title ?? 'Frequently Asked Questions' }}</h2>
        <div class="mt-8 space-y-3">@foreach($faqs as $f)<x-faq-item :question="$f->question"><p>{{ $f->answer }}</p></x-faq-item>@endforeach</div>
    </div>
</section>
