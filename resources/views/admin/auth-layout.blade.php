<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin login') | {{ $site['brand_name'] }}</title>
    @vite(['resources/css/app.css'])
</head>
@php $img = fn (string $f) => asset("images/france/{$f}").'?v='.@filemtime(public_path("images/france/{$f}")); @endphp
<body class="min-h-screen bg-brand-night text-brand-navy">
<div class="min-h-screen lg:grid lg:grid-cols-[1.1fr_1fr]">
    {{-- Photo panel: the brand, a short welcome and what the admin does. Hidden on phones, where the form is a card on the photo. --}}
    <aside class="relative hidden lg:flex flex-col justify-between overflow-hidden p-12 text-white" aria-hidden="true">
        <img src="{{ $img('home-hero.webp') }}" alt="" class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-brand-night via-brand-night/55 to-brand-navy/40"></div>
        <img src="{{ $img('logo-white.webp') }}" alt="" class="relative h-12 w-auto self-start">
        <div class="relative max-w-lg">
            <p class="font-serif text-4xl leading-tight">Your France tours, <em class="text-brand-gold">beautifully</em> looked after.</p>
            <ul class="mt-8 space-y-3 text-white/85">
                <li class="flex items-center gap-3"><span class="grid h-8 w-8 place-items-center rounded-full bg-white/15 text-brand-gold">&#10003;</span> Answer new enquiries</li>
                <li class="flex items-center gap-3"><span class="grid h-8 w-8 place-items-center rounded-full bg-white/15 text-brand-gold">&#10003;</span> Keep packages and pages up to date</li>
                <li class="flex items-center gap-3"><span class="grid h-8 w-8 place-items-center rounded-full bg-white/15 text-brand-gold">&#10003;</span> Watch where your leads come from</li>
            </ul>
        </div>
    </aside>

    <main class="relative grid min-h-screen place-items-center p-4 sm:p-8">
        <div class="absolute inset-0 bg-cover bg-center lg:hidden" aria-hidden="true" style="background-image: linear-gradient(rgba(15,34,48,.78), rgba(15,34,48,.9)), url('{{ $img('home-hero-800.webp') }}')"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white p-8 shadow-2xl sm:p-10 lg:bg-transparent lg:p-0 lg:shadow-none">
            <img src="{{ $img('logo.webp') }}" alt="{{ $site['brand_name'] }}" class="mb-8 h-11 w-auto lg:hidden">
            <p class="text-sm font-bold uppercase tracking-widest text-brand-red lg:text-brand-gold">@yield('eyebrow', 'Admin area')</p>
            <h1 class="mt-2 text-3xl font-extrabold lg:text-white">@yield('heading', 'Welcome back')</h1>
            <p class="mt-2 text-ink-soft lg:text-white/75">@yield('lead')</p>
            @yield('body')
        </div>
    </main>
</div>
@stack('scripts')
</body>
</html>
