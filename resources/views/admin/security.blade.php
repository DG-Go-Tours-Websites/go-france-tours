@extends('admin.layout')
@section('title', 'Security')
@section('heading', 'Security')

@section('content')
<div class="max-w-4xl space-y-6">
    @if(session('sec_error'))<p class="rounded-lg border border-brand-red bg-red-50 p-3 font-bold text-brand-red-dark" role="alert">{{ session('sec_error') }}</p>@endif

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl bg-white p-5 shadow"><p class="text-sm text-ink-soft">Blocked IP addresses</p><p class="text-3xl font-extrabold">{{ $blocks->count() }}</p></div>
        <div class="rounded-xl bg-white p-5 shadow"><p class="text-sm text-ink-soft">Failed sign-ins, last 24 h</p><p class="text-3xl font-extrabold">{{ $failures24 }}</p></div>
        <div class="rounded-xl bg-white p-5 shadow"><p class="text-sm text-ink-soft">Admins with 2FA or a passkey</p><p class="text-3xl font-extrabold">{{ $users->filter(fn ($u) => \App\Support\Security\Sec::hasTwoFactor($u) || ($passkeys[$u->id] ?? 0) > 0)->count() }} / {{ $users->count() }}</p></div>
    </div>

    <form method="POST" action="{{ route('admin.security.update') }}" class="space-y-6" autocomplete="off">
        @csrf @method('PUT')

        <section class="grid gap-4 rounded-xl bg-white p-5 shadow sm:grid-cols-3">
            <h2 class="text-xl sm:col-span-3">Brute-force protection</h2>
            <x-admin.field name="sec_lockout_enabled" label="Block IPs with repeated failed sign-ins" type="checkbox" :value="$v['sec_lockout_enabled']" class="sm:col-span-3"/>
            <x-admin.field name="sec_max_attempts" label="Failed attempts allowed" type="number" :value="$v['sec_max_attempts']" required help="3 to 20."/>
            <x-admin.field name="sec_window_minutes" label="…within (minutes)" type="number" :value="$v['sec_window_minutes']" required/>
            <x-admin.field name="sec_block_minutes" label="Block for (minutes)" type="number" :value="$v['sec_block_minutes']" required help="60 = one hour, 1440 = one day."/>
            <x-admin.field name="sec_alert_enabled" label="Email an alert with the IP address when an IP is blocked" type="checkbox" :value="$v['sec_alert_enabled']" class="sm:col-span-3"/>
            <x-admin.field name="sec_alert_email" label="Send alerts to" :value="$v['sec_alert_email']" class="sm:col-span-3" placeholder="{{ \App\Models\Setting::get('notification_emails') ?: 'name@example.com' }}"
                help="One or more addresses separated by commas. Empty = the notification emails in Site settings."/>
            @if($mailLog)<p class="rounded-lg border border-amber-500 bg-amber-50 p-3 text-sm sm:col-span-3">This server is set to <b>write emails to a log file instead of sending them</b> (MAIL_MAILER=log), so alerts will not arrive until real email sending is set up in the server .env.</p>@endif
            <x-admin.field name="sec_allow_ips" label="Never block these IP addresses (your office)" type="textarea" :rows="2" :value="$v['sec_allow_ips']" class="sm:col-span-3" help="One per line. Your address now: {{ $myIp }}"/>
        </section>

        <section class="grid gap-4 rounded-xl bg-white p-5 shadow sm:grid-cols-2">
            <h2 class="text-xl sm:col-span-2">Shared threat network</h2>
            <p class="text-sm text-ink-soft sm:col-span-2">Uses <b>AbuseIPDB</b>, a community list of addresses that attack websites. Each visitor to the sign-in screens is checked; an address with a high abuse score is refused before it can try a password. Only the visitor's IP address is sent. If the service cannot be reached, visitors are let through and the local protection above still applies. Free keys at abuseipdb.com (Account &gt; API).</p>
            <x-admin.field name="sec_network_enabled" label="Check visitors against the threat network" type="checkbox" :value="$v['sec_network_enabled']" class="sm:col-span-2"/>
            <div>
                <x-admin.field name="sec_network_key" label="AbuseIPDB API key" type="password" :placeholder="$networkKeyHint ?: 'paste your key'" help="{{ $networkKeySet ? 'A key is saved ('.$networkKeyHint.'). Leave blank to keep it.' : 'Stored encrypted and never shown again.' }}"/>
                @if($networkKeySet)<label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_network_key" value="1" class="size-4 accent-brand-red"> Remove the saved key</label>@endif
            </div>
            <x-admin.field name="sec_network_threshold" label="Refuse at abuse score of" type="number" :value="$v['sec_network_threshold']" required help="25 to 100. 75 is a safe default."/>
            <x-admin.field name="sec_network_report" label="Also share the addresses I block with the network (sends only the IP)" type="checkbox" :value="$v['sec_network_report']" class="sm:col-span-2"/>
        </section>

        <section class="grid gap-4 rounded-xl bg-white p-5 shadow sm:grid-cols-2">
            <h2 class="text-xl sm:col-span-2">Login and user security</h2>
            <x-admin.field name="sec_require_2fa" label="Require every admin and editor to use two-factor or a passkey" type="checkbox" :value="$v['sec_require_2fa']" class="sm:col-span-2"
                help="Users without one are sent to My security until they set it up. Set yours up first."/>
            <x-admin.field name="sec_password_min" label="Minimum password length" type="number" :value="$v['sec_password_min']" required help="12 to 64. Passwords also need upper and lower case letters, a number and a symbol, and may not contain the user's name or email."/>
            <x-admin.field name="admin_login_path" label="Custom login address" :value="$v['admin_login_path']" placeholder="e.g. team-door-7k" class="sm:col-span-2"
                help="{{ url('/') }}/… Leave empty for the normal {{ url('/admin/login') }}. When set, /admin/login stops working and the admin looks like it does not exist to visitors who are not signed in. Write the new address down: if you forget it, ask the developer to run 'php artisan security:reset-login-path'."/>
            <div class="sm:col-span-2"><button class="btn btn-primary">Save security settings</button></div>
        </section>
    </form>

    <form method="POST" action="{{ route('admin.security.network-test') }}" class="-mt-3">@csrf<button class="btn btn-outline btn-sm">Test the threat network key</button></form>

    <section class="rounded-xl bg-white p-5 shadow">
        <h2 class="text-xl">Blocked addresses</h2>
        @if($blocks->isEmpty())<p class="mt-2 text-sm text-ink-soft">None right now.</p>@else
            <div class="mt-3 overflow-x-auto"><table class="w-full text-left text-sm">
                <thead><tr class="border-b text-ink-soft"><th class="py-2 pr-3">IP</th><th class="pr-3">Why</th><th class="pr-3">Until</th><th></th></tr></thead>
                @foreach($blocks as $b)
                    <tr class="border-b align-top"><td class="py-2 pr-3 font-mono font-bold">{{ $b->ip }}</td>
                        <td class="pr-3">{{ $b->reason }} <span class="rounded bg-gray-100 px-1.5 text-xs">{{ $b->source }}</span></td>
                        <td class="pr-3 whitespace-nowrap">{{ $b->blocked_until ? $b->blocked_until->diffForHumans() : 'until lifted' }}</td>
                        <td><form method="POST" action="{{ route('admin.security.unblock', $b) }}">@csrf @method('DELETE')<button class="text-brand-link underline">Unblock</button></form></td></tr>
                @endforeach
            </table></div>
        @endif
        <form method="POST" action="{{ route('admin.security.block') }}" class="mt-4 flex flex-wrap items-end gap-2">@csrf
            <div><label class="field-label" for="b-ip">Block an address</label><input id="b-ip" name="ip" class="field-input" placeholder="203.0.113.7" required></div>
            <div><label class="field-label" for="b-h">For (hours, empty = until lifted)</label><input id="b-h" name="hours" type="number" min="1" class="field-input w-32"></div>
            <button class="btn btn-outline btn-sm">Block</button>
        </form>
        @error('ip')<p class="field-error mt-2">{{ $message }}</p>@enderror
    </section>

    <section class="rounded-xl bg-white p-5 shadow">
        <h2 class="text-xl">Admin users</h2>
        <div class="mt-3 overflow-x-auto"><table class="w-full text-left text-sm">
            <thead><tr class="border-b text-ink-soft"><th class="py-2 pr-3">Name</th><th class="pr-3">Role</th><th class="pr-3">Authenticator</th><th class="pr-3">Passkeys</th><th class="pr-3">Last sign-in</th><th></th></tr></thead>
            @foreach($users as $u)
                <tr class="border-b"><td class="py-2 pr-3 font-bold">{{ $u->name }}<br><span class="font-normal text-ink-soft">{{ $u->email }}</span></td>
                    <td class="pr-3">{{ \App\Models\AdminUser::ROLES[$u->role] ?? $u->role }}</td>
                    <td class="pr-3">{{ \App\Support\Security\Sec::hasTwoFactor($u) ? 'On' : 'Off' }}</td>
                    <td class="pr-3">{{ $passkeys[$u->id] ?? 0 }}</td>
                    <td class="pr-3">{{ $u->last_login_at?->diffForHumans() ?? 'never' }}</td>
                    <td>@if(\App\Support\Security\Sec::hasTwoFactor($u) || ($passkeys[$u->id] ?? 0) > 0)<form method="POST" action="{{ route('admin.users.reset-security', $u) }}" onsubmit="return confirm('Turn off {{ e($u->name) }}\'s two-factor and passkeys? They will sign in with their password and set them up again.')">@csrf<button class="text-brand-link underline">Reset 2FA</button></form>@endif</td></tr>
            @endforeach
        </table></div>
    </section>

    <section class="rounded-xl bg-white p-5 shadow">
        <h2 class="text-xl">Recent failed sign-ins</h2>
        @if($failures->isEmpty())<p class="mt-2 text-sm text-ink-soft">None recorded.</p>@else
            <div class="mt-3 overflow-x-auto"><table class="w-full text-left text-sm">
                <thead><tr class="border-b text-ink-soft"><th class="py-2 pr-3">When</th><th class="pr-3">IP</th><th class="pr-3">Email tried</th><th>Step</th></tr></thead>
                @foreach($failures as $f)<tr class="border-b"><td class="py-1.5 pr-3 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($f->created_at)->diffForHumans() }}</td><td class="pr-3 font-mono">{{ $f->ip }}</td><td class="pr-3">{{ $f->email ?? '-' }}</td><td>{{ $f->stage }}</td></tr>@endforeach
            </table></div>
        @endif
    </section>
</div>
@endsection
