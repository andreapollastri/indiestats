<x-mail::message>
# {{ __('Your sign-in code') }}

{{ __('Enter this code in IndieStats to go on.') }}

<x-mail::panel>
<div style="font-family: ui-monospace, 'SF Mono', Menlo, Consolas, monospace; font-size: 32px; font-weight: 700; letter-spacing: 8px; text-align: center;">{{ $code }}</div>
</x-mail::panel>

{{ __('It works for :minutes minutes, in the browser that asked for it. If it was not you, change your password.', ['minutes' => $minutes]) }}
</x-mail::message>
