{{--
    Lisans kartı. Anahtar maskelidir; tam anahtar kullanıcı isteğiyle `<details>` içinde açılır (JS'siz çalışır) ve kopyala
    düğmesi yalnız JS varken görünür (`ui.code-block`). İptal edilmiş lisansın anahtarı gösterilmez.
    Veri: $license (`PortalLicenseCards` kart verisi).
--}}
<x-ui.card as="article" class="account-license" :aria-labelledby="'license-'.$license['id']">
    <x-ui.card.header>
        <x-ui.card.title as="h2" :id="'license-'.$license['id']">{{ $license['plan'] }}</x-ui.card.title>
        <x-ui.card.description>
            <x-ui.literal mono>{{ $license['masked'] }}</x-ui.literal>
        </x-ui.card.description>
        <x-slot:action>
            <x-ui.badge dot :variant="$license['status']['variant']">{{ $license['status']['label'] }}</x-ui.badge>
        </x-slot:action>
    </x-ui.card.header>

    <x-ui.card.content class="ui-stack" data-gap="sm">
        @if ($license['key'] !== null)
            <x-ui.collapsible>
                <x-slot:trigger>{{ __('site_customer_area.licenses.show_key') }}</x-slot:trigger>
                <div class="ui-stack" data-gap="sm">
                    <x-ui.code-block :code="$license['key']" :title="__('site_customer_area.licenses.key')" :copy="true" wrap />
                    <x-ui.text variant="caption">{{ __('site_customer_area.licenses.key_hint') }}</x-ui.text>
                </div>
            </x-ui.collapsible>
        @endif

        <x-ui.description-list variant="divided" size="sm">
            <x-ui.description-list.item :term="__('site_customer_area.licenses.term.'.$license['term']['kind'])">
                @if ($license['term']['date'])
                    <time datetime="{{ $license['term']['iso'] }}">{{ $license['term']['date'] }}</time>
                @else
                    {{ __('site_customer_area.licenses.no_expiry') }}
                @endif
            </x-ui.description-list.item>

            <x-ui.description-list.item :term="__('site_customer_area.licenses.domains')">
                @forelse ($license['installations'] as $installation)
                    <span class="account-domain">
                        <x-ui.literal>{{ $installation['domain'] }}</x-ui.literal>
                        @if ($installation['label'])
                            <x-ui.text as="span" tone="muted">({{ $installation['label'] }})</x-ui.text>
                        @endif
                        @if ($installation['seen'])
                            <x-ui.text as="span" tone="muted">{{ __('site_customer_area.licenses.last_seen', ['at' => $installation['seen']]) }}</x-ui.text>
                        @endif
                    </span>
                @empty
                    <x-ui.text as="span" tone="muted">{{ __('site_customer_area.licenses.no_domain') }}</x-ui.text>
                @endforelse
            </x-ui.description-list.item>

            <x-ui.description-list.item :term="__('site_customer_area.licenses.modules')">
                @if ($license['modules'] === [])
                    <x-ui.text as="span" tone="muted">{{ __('site_customer_area.licenses.no_modules') }}</x-ui.text>
                @else
                    <x-ui.tag-list :items="$license['modules']" size="sm" :label="__('site_customer_area.licenses.modules')" />
                @endif
            </x-ui.description-list.item>

            <x-ui.description-list.item :term="__('site_customer_area.licenses.version')">
                <x-ui.literal>{{ $license['version'] ?? '-' }}</x-ui.literal>
            </x-ui.description-list.item>

            <x-ui.description-list.item :term="__('site_customer_area.licenses.last_check')">
                @if ($license['lastCheck']['at'])
                    {{ $license['lastCheck']['at'] }}
                    @if ($license['lastCheck']['verdict'])
                        <x-ui.text as="span" tone="muted">({{ $license['lastCheck']['verdict'] }})</x-ui.text>
                    @endif
                @else
                    <x-ui.text as="span" tone="muted">{{ __('site_customer_area.licenses.never_checked') }}</x-ui.text>
                @endif
            </x-ui.description-list.item>
        </x-ui.description-list>
    </x-ui.card.content>
</x-ui.card>
