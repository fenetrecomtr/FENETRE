<x-mail::message>
# {{ __('accounts.mail.password.heading') }}

{{ __('accounts.mail.password.body', ['name' => $account->name, 'brand' => $brand]) }}

<x-mail::button :url="$url">
{{ __('accounts.mail.password.button') }}
</x-mail::button>

{{ __('accounts.mail.password.expires', ['minutes' => $minutes]) }}

{{ __('accounts.mail.password.ignore') }}

{{ $brand }}
</x-mail::message>
