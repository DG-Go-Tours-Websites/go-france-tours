@php $badgeIcon = fn (string $f) => asset("images/france/{$f}").'?v='.@filemtime(public_path("images/france/{$f}")); @endphp
<ul class="ty-pkg-badges mx-auto flex max-w-[39.75rem] flex-col items-center justify-center gap-[0.9375rem] text-left text-white sm:flex-row sm:items-stretch">
    @foreach(array_filter([
        ['pkg-travelers.png', 44, 'Trusted by', '10,000+', '', 'Luxury Travelers'],
        ($site['google_rating_enabled'] ?? '0') === '1' ? ['pkg-trophy.png', 22, 'Rated', $site['google_rating'].'/5', 'on Google', '& Trip Advisor'] : null,
        ['pkg-plane.png', 22, 'Tailored Adventure', '', '', 'for Over'],
    ]) as [$image, $width, $lead, $number, $after, $second])
        <li class="flex min-h-11 w-[17.5rem] items-center gap-4 rounded-[7px] border border-white/60 bg-white/20 px-4 py-1.5 sm:w-auto sm:flex-1 sm:gap-3 sm:px-3">
            <span class="flex w-11 shrink-0 justify-center max-sm:ml-6"><img src="{{ $badgeIcon($image) }}" alt="" width="{{ $width }}" height="{{ $width === 44 ? 20 : 22 }}"></span>
            <span>{{ $lead }} @if($number)<span class="text-brand-gold">{{ $number }}</span>@endif {{ $after }}<br>{{ $second }} @if(! $number)<span class="text-brand-gold">10 Years</span>@endif</span>
        </li>
    @endforeach
</ul>
