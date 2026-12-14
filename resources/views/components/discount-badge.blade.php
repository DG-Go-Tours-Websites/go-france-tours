{{-- "10% off" pill in a package photo's upper corner, measured on gofrancetours.com: white starburst with a % in it. --}}
@props(['percent'])
<span {{ $attributes->merge(['class' => 'pointer-events-none absolute right-5 top-5 flex h-[31px] items-center gap-2.5 rounded-full bg-brand-red px-5 text-lg font-semibold uppercase leading-none text-white']) }}>
    <svg viewBox="0 0 24 24" class="size-[22px] shrink-0" aria-hidden="true">
        <path fill="currentColor" d="M12.0 0.0 L15.8 2.9 L20.5 3.5 L21.1 8.2 L24.0 12.0 L21.1 15.8 L20.5 20.5 L15.8 21.1 L12.0 24.0 L8.2 21.1 L3.5 20.5 L2.9 15.8 L0.0 12.0 L2.9 8.2 L3.5 3.5 L8.2 2.9z"/>
        <g fill="none" stroke="var(--color-brand-red)" stroke-width="1.8">
            <circle cx="8.8" cy="8.8" r="1.7"/><circle cx="15.2" cy="15.2" r="1.7"/><path d="M16 7.500 8 16.500" stroke-linecap="round"/>
        </g>
    </svg>
    {{ $percent }}% off
</span>
