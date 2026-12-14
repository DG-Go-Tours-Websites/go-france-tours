@props(['question', 'open' => false, 'boxed' => false])
{{-- Native <details>: works without JavaScript and is fully crawlable --}}
<details @class(['group bg-white border', 'rounded-xl border-brand-sky shadow-sm' => ! $boxed, 'border-brand-sky' => $boxed]) @if($open) open @endif>
    <summary class="ty-faq-q flex items-center justify-between gap-4 cursor-pointer list-none px-5 py-4 font-bold text-lg {{ $boxed ? 'group-open:bg-brand-blue group-open:text-white [&_svg]:hidden' : '' }}">
        <span>{{ $question }}</span>
        <x-icon name="chevron-down" class="w-5 h-5 shrink-0 transition-transform group-open:rotate-180"/>
    </summary>
    <div class="ty-faq-a px-5 pb-5 text-ink-soft prose-ggt {{ $boxed ? 'pt-4 !max-w-none' : '' }}">{{ $slot }}</div>
</details>
