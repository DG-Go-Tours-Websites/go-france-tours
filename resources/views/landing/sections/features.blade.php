@if(($s['layout'] ?? '') === 'panel')
<section class="grid lg:grid-cols-2" aria-labelledby="s{{ $n }}">
    <div class="mobile-center flex justify-end bg-brand-blue px-4 py-12 text-white sm:px-8 lg:py-16">
        <div class="w-full max-w-[40rem]">
            <h2 id="s{{ $n }}" class="ty-feature-title">{{ $s['title'] }}</h2>
            <p class="ty-feature-lead mt-4 border-b border-white/30 pb-6 text-white/95">{{ $s['text'] }}</p>
            @if(! empty($s['subtitle']))<h3 class="ty-feature-subtitle mt-6">{{ $s['subtitle'] }}</h3>@endif
            <ul class="mt-6 grid gap-6 text-left max-lg:text-center sm:grid-cols-2">
                @foreach($s['points'] as $point)
                    <li>
                        @if(! empty($point['icon']))<x-why-icon :name="$point['icon']" class="size-9 max-lg:mx-auto"/>@endif
                        <span class="ty-list-point-title mt-2 block font-bold">{{ $point['title'] }}</span>
                        <span class="ty-list-point-text block text-sm text-white/90">{{ $point['text'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    <x-design-picture name="why-photo" alt="" sizes="(min-width: 1024px) 50vw, 100vw" class="h-full min-h-72 w-full object-cover"/>
</section>
@else
<section aria-labelledby="s{{ $n }}">
    <div class="container-x grid items-center gap-10 py-14 lg:py-20 {{ ! empty($s['image']) ? 'lg:grid-cols-2' : '' }}">
        <div class="mobile-center">
            <h2 id="s{{ $n }}" class="ty-feature-title">{{ $s['title'] }}</h2>
            <p class="ty-feature-lead mt-4 text-ink-soft">{{ $s['text'] }}</p>
            @if(! empty($s['subtitle']))<h3 class="ty-feature-subtitle mt-6">{{ $s['subtitle'] }}</h3>@endif
            <ul class="mt-6 grid gap-4 text-left {{ empty($s['image']) ? 'sm:grid-cols-2 lg:grid-cols-3' : '' }}">
                @foreach($s['points'] as $point)
                    <li class="flex gap-3"><x-icon name="check" class="mt-1 size-5 shrink-0 text-brand-red"/><span><span class="ty-list-point-title block font-bold">{{ $point['title'] }}</span><span class="ty-list-point-text block text-sm text-ink-soft">{{ $point['text'] }}</span></span></li>
                @endforeach
            </ul>
            @if(! empty($s['button']))<button type="button" class="btn btn-primary btn-campaign mt-8" @click="$store.modal.show()">{{ $s['button'] }}</button>@endif
        </div>
        @if(! empty($s['image']))<x-picture :path="$s['image']" alt="" sizes="(min-width: 1024px) 50vw, 100vw" class="w-full rounded object-cover"/>@endif
    </div>
</section>
@endif
