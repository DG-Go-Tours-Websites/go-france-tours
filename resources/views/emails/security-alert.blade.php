Security alert for the {{ $site['brand_name'] ?? config('app.name') }} admin

An IP address has been blocked after repeated failed sign-ins.

IP address:   {{ $block->ip }}
Failed tries: {{ $block->failed_count }}
@if($emails)
Emails tried: {{ implode(', ', $emails) }}
@endif
Blocked until: {{ $block->blocked_until ? $block->blocked_until->toDayDateTimeString().' ('.config('app.timezone').')' : 'an administrator lifts the block' }}
Time:          {{ now()->toDayDateTimeString() }} ({{ config('app.timezone') }})

Nobody signed in. If this was you or a colleague, an administrator can lift the block in Admin > Security.
If you do not recognise it, no action is needed: the address stays blocked. Turning on two-factor authentication for every admin (Admin > Security) is a good next step.
