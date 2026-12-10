<span {{ $attributes->merge(['class' => 'inline-flex gap-0.5 text-brand-star']) }} role="img" aria-label="Five stars">
    @for($i = 0; $i < 5; $i++)<x-icon name="star" class="size-4 fill-current"/>@endfor
</span>
