<x-mail::message>
# Settlement Released

Your liquid assets have been successfully processed and released.

**Amount:** ${{ number_format($amount, 2) }}
**Status:** DISPATCHED
**Temporal:** {{ now()->toDateTimeString() }}

The funds should arrive in your designated account within the standard processing window.

<x-mail::button :url="config('app.url') . '/dashboard'">
Access Command Center
</x-mail::button>

Stay Secure,<br>
{{ config('app.name') }} Security Protocol
</x-mail::message>
