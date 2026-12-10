<x-mail::message>
# {{ __('accounts.mail.locked.heading') }}

{{ __('accounts.mail.locked.body', ['brand' => $brand, 'minutes' => $minutes]) }}

<x-mail::button :url="$forgotUrl">
{{ __('accounts.mail.locked.button') }}
</x-mail::button>

{{ __('accounts.mail.locked.ignore') }}

{{ $brand }}
</x-mail::message>
