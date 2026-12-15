<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin login | {{ $site['brand_name'] }}</title>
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
            <p class="text-sm font-bold uppercase tracking-widest text-brand-red lg:text-brand-gold">Admin area</p>
            <h1 class="mt-2 text-3xl font-extrabold lg:text-white">Welcome back</h1>
            <p class="mt-2 text-ink-soft lg:text-white/75">Sign in to manage {{ $site['brand_name'] }}.</p>

            <form method="POST" action="{{ route('admin.login.submit') }}" class="mt-8 space-y-5 lg:rounded-2xl lg:bg-white lg:p-8 lg:shadow-2xl">
                @csrf
                <div>
                    <label for="email" class="field-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field-input">
                </div>
                <div>
                    <label for="password" class="field-label">Password</label>
                    <div class="relative">
                        <input id="password" type="password" name="password" required autocomplete="current-password" class="field-input pr-20">
                        <button type="button" id="toggle-pw" class="absolute inset-y-0 right-0 px-4 text-sm font-bold text-brand-link hover:underline" aria-controls="password" aria-pressed="false">Show</button>
                    </div>
                </div>
                @error('email')<p class="field-error rounded-lg bg-red-50 px-3 py-2" role="alert">{{ $message }}</p>@enderror
                @if(session('status'))<p class="rounded-lg bg-green-50 px-3 py-2 font-bold text-green-800">{{ session('status') }}</p>@endif
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="accent-brand-red"> Keep me signed in</label>
                <button class="btn btn-primary btn-lg w-full" type="submit">Sign in</button>
            </form>
            <p class="mt-6 text-center text-sm text-ink-soft lg:text-white/60">Trouble signing in? Ask an administrator to reset your password.</p>
        </div>
    </main>
</div>
<script>
document.getElementById('toggle-pw').addEventListener('click', function () {
    var f = document.getElementById('password'), show = f.type === 'password';
    f.type = show ? 'text' : 'password';
    this.textContent = show ? 'Hide' : 'Show';
    this.setAttribute('aria-pressed', show);
});
</script>
</body>
</html>
