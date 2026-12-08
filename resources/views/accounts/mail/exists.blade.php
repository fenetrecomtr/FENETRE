<x-mail::message>
# {{ __('accounts.mail.exists.heading') }}

{{ __('accounts.mail.exists.body', ['brand' => $brand]) }}

<x-mail::button :url="$loginUrl">
{{ __('accounts.mail.exists.button') }}
</x-mail::button>

[{{ __('accounts.mail.exists.forgot') }}]({{ $forgotUrl }})

{{ __('accounts.mail.exists.ignore') }}

{{ $brand }}
</x-mail::message>
