{{--
    İletişim bilgileri kartı. Değerlerin tamamı ayarlardan gelir (`BrandContact`); boş ya da geçersiz alan basılmaz.
    Veri: $contact — phone, whatsapp, email {display|address, href}; address, directionsUrl; hours (satırlar).
--}}
<x-ui.card>
    <x-ui.card.header>
        <x-ui.card.title as="h2" id="site-contact-details-title">{{ __('site_forms.contact.title') }}</x-ui.card.title>
    </x-ui.card.header>

    <x-ui.card.content>
        <x-ui.contact-list variant="grid">
            @if ($contact['phone'])
                <x-ui.contact-list.item icon="phone" :label="__('site_forms.contact.phone')">
                    <x-ui.link :href="$contact['phone']['href']">{{ $contact['phone']['display'] }}</x-ui.link>
                </x-ui.contact-list.item>
            @endif

            @if ($contact['whatsapp'])
                <x-ui.contact-list.item icon="chat-bubble-left-right" :label="__('site_forms.contact.whatsapp')">
                    <x-ui.link :href="$contact['whatsapp']['href']" external>{{ $contact['whatsapp']['display'] }}</x-ui.link>
                </x-ui.contact-list.item>
            @endif

            @if ($contact['email'])
                <x-ui.contact-list.item icon="envelope" :label="__('site_forms.contact.email')">
                    <x-ui.link :href="$contact['email']['href']">{{ $contact['email']['address'] }}</x-ui.link>
                </x-ui.contact-list.item>
            @endif

            @if ($contact['address'])
                <x-ui.contact-list.item icon="map-pin" :label="__('site_forms.contact.address')">
                    <x-ui.address :value="$contact['address']" />
                    <x-ui.link :href="$contact['directionsUrl']" external>{{ __('site_forms.contact.directions') }}</x-ui.link>
                </x-ui.contact-list.item>
            @endif

            @if ($contact['hours'] !== [])
                <x-ui.contact-list.item icon="clock" :label="__('site_forms.contact.hours')">
                    <ul class="ui-stack" data-gap="xs" data-width="sm">
                        @foreach ($contact['hours'] as $row)
                            <x-ui.summary-row as="li" :label="$row['label']" :value="$row['closed'] ? __('site_forms.contact.closed') : $row['opens'].'–'.$row['closes']" />
                        @endforeach
                    </ul>
                </x-ui.contact-list.item>
            @endif
        </x-ui.contact-list>
    </x-ui.card.content>
</x-ui.card>
