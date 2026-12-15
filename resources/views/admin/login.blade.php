@extends('admin.auth-layout')
@section('lead', 'Sign in to manage '.$site['brand_name'].'.')

@section('body')
<form method="POST" action="{{ $action ?? \App\Support\Security\Sec::loginUrl() }}" class="mt-8 space-y-5 lg:rounded-2xl lg:bg-white lg:p-8 lg:shadow-2xl">
    @csrf
    <div>
        <label for="email" class="field-label">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username webauthn" class="field-input">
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
    <div id="passkey-box" hidden>
        <p class="my-1 text-center text-xs uppercase tracking-widest text-ink-soft">or</p>
        <button type="button" id="passkey-login" class="btn btn-outline-blue btn-lg w-full">Sign in with a passkey</button>
        <p id="passkey-msg" class="field-error mt-2" role="alert" hidden></p>
    </div>
</form>
<p class="mt-6 text-center text-sm text-ink-soft lg:text-white/60">Trouble signing in? Ask an administrator to reset your password.</p>
@endsection

@push('scripts')
@include('admin.partials.passkey-js')
<script>
document.getElementById('toggle-pw').addEventListener('click', function () {
    var f = document.getElementById('password'), show = f.type === 'password';
    f.type = show ? 'text' : 'password';
    this.textContent = show ? 'Hide' : 'Show';
    this.setAttribute('aria-pressed', show);
});
if (window.PublicKeyCredential) {
    var box = document.getElementById('passkey-box'), msg = document.getElementById('passkey-msg');
    box.hidden = false;
    document.getElementById('passkey-login').addEventListener('click', async function () {
        msg.hidden = true;
        try {
            var res = await gftPasskey.login('{{ route('admin.passkey.options') }}', '{{ route('admin.passkey.login') }}', '{{ csrf_token() }}');
            window.location = res.redirect;
        } catch (e) { msg.textContent = e.message || 'Passkey sign-in did not work.'; msg.hidden = false; }
    });
}
</script>
@endpush
