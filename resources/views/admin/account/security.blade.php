@extends('admin.layout')
@section('title', 'My security')
@section('heading', 'My security')

@section('content')
<div class="max-w-3xl space-y-6">
    @if($required && ! $twoFactor && $passkeys->isEmpty())
        <p class="rounded-lg border border-brand-red bg-red-50 p-3 font-bold text-brand-red-dark" role="alert">Your administrator requires two-factor authentication. Turn on the authenticator app or add a passkey below to keep using the admin.</p>
    @endif

    @if(session('recovery_codes'))
        <div class="rounded-xl border-2 border-amber-500 bg-amber-50 p-5 shadow" role="alert">
            <h2 class="text-xl">Save your backup codes now</h2>
            <p class="mt-1 text-sm">If you lose your phone, each of these codes signs you in once. They are shown only this one time: print them or keep them in a password manager.</p>
            <ul class="mt-3 grid grid-cols-2 gap-2 font-mono text-lg font-bold sm:grid-cols-4">@foreach(session('recovery_codes') as $c)<li class="rounded bg-white px-3 py-2 text-center">{{ $c }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Authenticator app --}}
    <section class="rounded-xl bg-white p-5 shadow">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-xl">Authenticator app (two-factor)</h2>
            @if($twoFactor)<span class="inline-flex items-center gap-2 rounded-full bg-green-100 px-3 py-1 text-sm font-bold text-green-800"><span class="size-2 rounded-full bg-green-600"></span> On</span>
            @else<span class="inline-flex items-center gap-2 rounded-full bg-amber-100 px-3 py-1 text-sm font-bold text-amber-900"><span class="size-2 rounded-full bg-amber-600"></span> Off</span>@endif
        </div>
        <p class="mt-2 text-sm text-ink-soft">After your password you also type a 6-digit code from an app on your phone (Google Authenticator, Microsoft Authenticator, Authy, 1Password). A stolen password alone then cannot get in.</p>

        @if($twoFactor)
            <p class="mt-3 text-sm">You have <b>{{ $codesLeft }}</b> unused backup {{ \Illuminate\Support\Str::plural('code', $codesLeft) }}.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <form method="POST" action="{{ route('admin.account.two-factor.codes') }}" class="space-y-2">@csrf
                    <label class="field-label" for="pw-codes">Your password</label>
                    <input id="pw-codes" type="password" name="current_password" required autocomplete="current-password" class="field-input">
                    <button class="btn btn-outline btn-sm">Make new backup codes</button>
                </form>
                <form method="POST" action="{{ route('admin.account.two-factor.disable') }}" class="space-y-2">@csrf
                    <label class="field-label" for="pw-off">Your password</label>
                    <input id="pw-off" type="password" name="current_password" required autocomplete="current-password" class="field-input">
                    <button class="btn btn-outline btn-sm">Turn off two-factor</button>
                </form>
            </div>
            @error('current_password')<p class="field-error mt-2">{{ $message }}</p>@enderror
        @elseif($pending)
            <ol class="mt-4 space-y-4 text-sm">
                <li><b>1.</b> Open your authenticator app and scan this picture:
                    <div class="mt-2 inline-block rounded-lg border bg-white p-2">{!! $qr !!}</div>
                    <p class="mt-1 text-ink-soft">Cannot scan? Type this key into the app instead: <code class="break-all rounded bg-gray-100 px-2 py-1 font-bold">{{ $pending }}</code></p></li>
                <li><b>2.</b> Type the 6-digit code the app now shows:
                    <form method="POST" action="{{ route('admin.account.two-factor.confirm') }}" class="mt-2 flex flex-wrap items-start gap-2">@csrf
                        <input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus class="field-input w-40 text-center text-xl tracking-widest" placeholder="123456">
                        <button class="btn btn-primary">Turn on</button>
                    </form>
                    @error('code')<p class="field-error mt-1">{{ $message }}</p>@enderror</li>
            </ol>
            <form method="POST" action="{{ route('admin.account.two-factor.cancel') }}" class="mt-3">@csrf<button class="text-sm underline">Cancel</button></form>
        @else
            <form method="POST" action="{{ route('admin.account.two-factor.start') }}" class="mt-4">@csrf<button class="btn btn-primary">Set up two-factor</button></form>
        @endif
    </section>

    {{-- Passkeys --}}
    <section class="rounded-xl bg-white p-5 shadow" x-data="{ name: '', msg: '', busy: false, ok: typeof window.PublicKeyCredential !== 'undefined' }">
        <h2 class="text-xl">Passkeys</h2>
        <p class="mt-2 text-sm text-ink-soft">A passkey lets you sign in with your fingerprint, face or screen lock (or a security key) instead of typing a password, and cannot be phished. Add one for each device you use.</p>
        @if($passkeys->isNotEmpty())
            <ul class="mt-3 divide-y rounded-lg border">
                @foreach($passkeys as $p)
                    <li class="flex flex-wrap items-center justify-between gap-2 p-3 text-sm">
                        <span><b>{{ $p->name }}</b> <span class="text-ink-soft">added {{ $p->created_at->format('M j, Y') }}, {{ $p->last_used_at ? 'last used '.$p->last_used_at->diffForHumans() : 'not used yet' }}</span></span>
                        <form method="POST" action="{{ route('admin.account.passkeys.destroy', $p) }}" onsubmit="return confirm('Remove this passkey?')">@csrf @method('DELETE')<button class="text-brand-red underline">Remove</button></form>
                    </li>
                @endforeach
            </ul>
        @endif
        <template x-if="ok">
            <div class="mt-4 flex flex-wrap items-end gap-2">
                <div><label class="field-label" for="pk-name">Name (optional)</label><input id="pk-name" x-model="name" class="field-input" maxlength="80" placeholder="e.g. Work laptop"></div>
                <button type="button" class="btn btn-primary" :disabled="busy"
                    @click="busy = true; msg = ''; gftPasskey.register('{{ route('admin.account.passkeys.options') }}', '{{ route('admin.account.passkeys.store') }}', '{{ csrf_token() }}', name).then(() => location.reload()).catch(e => { msg = e.message; busy = false })">Add a passkey</button>
            </div>
        </template>
        <p x-show="!ok" class="mt-3 text-sm text-ink-soft">This browser does not support passkeys.</p>
        <p x-show="msg" x-text="msg" class="field-error mt-2" role="alert"></p>
    </section>

    {{-- Password --}}
    <section class="rounded-xl bg-white p-5 shadow">
        <h2 class="text-xl">Change my password</h2>
        <form method="POST" action="{{ route('admin.account.password') }}" class="mt-3 grid gap-4 sm:grid-cols-2">@csrf
            <x-admin.field name="current_password" label="Current password" type="password" required class="sm:col-span-2"/>
            <x-admin.field name="password" label="New password" type="password" required :help="\App\Support\Security\Sec::passwordHelp()"/>
            <x-admin.field name="password_confirmation" label="Confirm new password" type="password" required/>
            <div class="sm:col-span-2"><button class="btn btn-primary">Change password</button></div>
        </form>
    </section>
</div>
@include('admin.partials.passkey-js')
@endsection
