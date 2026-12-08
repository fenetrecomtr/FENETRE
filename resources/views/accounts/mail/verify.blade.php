<x-mail::message>
# {{ __('accounts.mail.verify.heading') }}

{{ __('accounts.mail.verify.body', ['name' => $account->name, 'brand' => $brand]) }}

<x-mail::button :url="$url">
{{ __('accounts.mail.verify.button') }}
</x-mail::button>

{{ __('accounts.mail.verify.expires', ['minutes' => $minutes]) }}

{{ __('accounts.mail.verify.ignore') }}

{{ $brand }}
</x-mail::message>
