{{--
    Yasal künye bölümü (`legal_notice`): başlık, giriş metni ve künye tablosu (`ui.description-list`).
    Yalnız panelde tanımlı satırlar gelir. Değişkenler: $uid, $title, $intro, $rows (key, label, value, href), $embedded.
--}}
<section @class(['ui-section-legal-notice', 'ui-container' => ! $embedded]) @unless ($embedded) data-width="reading" @endunless aria-labelledby="{{ $uid }}">
    <x-ui.heading id="{{ $uid }}" level="2" class="ui-section-legal-notice-title">{{ $title }}</x-ui.heading>

    @if (filled($intro))
        <p class="ui-section-legal-notice-intro">{{ $intro }}</p>
    @endif

    @if (count($rows) > 0)
        <x-ui.description-list variant="divided" class="ui-section-legal-notice-list">
            @foreach ($rows as $row)
                <x-ui.description-list.item :term="$row['label']">
                    @if ($row['href'])
                        <x-ui.link :href="$row['href']" variant="plain">{{ $row['value'] }}</x-ui.link>
                    @else
                        {{ $row['value'] }}
                    @endif
                </x-ui.description-list.item>
            @endforeach
        </x-ui.description-list>
    @endif
</section>
