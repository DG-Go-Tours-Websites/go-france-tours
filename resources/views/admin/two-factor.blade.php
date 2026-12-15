@extends('admin.auth-layout')
@section('title', 'Two-factor check')
@section('eyebrow', 'Step 2 of 2')
@section('heading', 'Enter your code')
@section('lead', 'Open your authenticator app and type the 6-digit code for '.$site['brand_name'].'.')

@section('body')
<form method="POST" action="{{ route('admin.two-factor.submit') }}" class="mt-8 space-y-5 lg:rounded-2xl lg:bg-white lg:p-8 lg:shadow-2xl">
    @csrf
    <div>
        <label for="code" class="field-label">Code</label>
        <input id="code" name="code" required autofocus inputmode="text" autocomplete="one-time-code" maxlength="20" class="field-input text-center text-2xl tracking-[.3em]" placeholder="123456">
        <p class="mt-1 text-xs text-ink-soft">Lost your phone? Type one of your backup codes (like <b>k3x9-p2mw</b>) instead. Each works once.</p>
    </div>
    @error('code')<p class="field-error rounded-lg bg-red-50 px-3 py-2" role="alert">{{ $message }}</p>@enderror
    <button class="btn btn-primary btn-lg w-full" type="submit">Verify and sign in</button>
</form>
<p class="mt-6 text-center text-sm"><a href="{{ \App\Support\Security\Sec::loginUrl() }}" class="text-brand-link underline lg:text-white/80">&larr; Back to sign in</a></p>
@endsection
