{{--
    Sayfa altı: alt bilgi (marka, açıklama, iletişim, sosyal bağlantılar, panelden düzenlenen sütunlar, yasal bağlantılar,
    telif, dil listesi), ardından telefon alt sekme çubuğu ve sabit katman bantları (onay, kurulum).
--}}
@php
    $footer = $chrome['footer'];
    $brand = $chrome['brand'];
    $contact = $footer['contact'];
    $hasContact = $contact['phone'] || $contact['email'] || $contact['address'];
@endphp

<x-ui.footer
    :columns="$footer['columns']"
    :legal="$footer['legal']"
    :social="$footer['social']"
    :description="$footer['description']"
    :copyright="$footer['copyright']"
>
    <x-slot:brand>
        <x-ui.brand :name="$brand['name']" :logo="$brand['logo']" />
    </x-slot:brand>

    <x-slot:aside>
        @if ($hasContact)
            <address class="ui-footer-contact">
                @if ($contact['phone'])
                    <p class="ui-footer-contact-row">
                        <x-ui.icon name="phone" size="sm" />
                        <span class="ui-sr-only">{{ __('site_chrome.contact.phone') }}</span>
                        <x-ui.link variant="muted" :href="$contact['phone_href']">{{ $contact['phone'] }}</x-ui.link>
                    </p>
                @endif

                @if ($contact['email'])
                    <p class="ui-footer-contact-row">
                        <x-ui.icon name="envelope" size="sm" />
                        <span class="ui-sr-only">{{ __('site_chrome.contact.email') }}</span>
                        <x-ui.link variant="muted" href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</x-ui.link>
                    </p>
                @endif

                @if ($contact['address'])
                    <p class="ui-footer-contact-row">
                        <x-ui.icon name="map-pin" size="sm" />
                        <span class="ui-sr-only">{{ __('site_chrome.contact.address') }}</span>
                        <x-ui.address as="span" :value="$contact['address']" />
                    </p>
                @endif
            </address>
        @endif
    </x-slot:aside>

    <x-slot:bottom>
        <x-ui.language-switcher variant="list" placement="top" :items="$chrome['languages']" :remember="$chrome['languageCookie']" />
    </x-slot:bottom>
</x-ui.footer>

@include('site.chrome.tabbar')
@include('site.chrome.overlays')
