{{--
    Plana dahil olanlar: onay ikonlu satırlar; bağlantısı olan madde profil sayfasına gider. Çok uzun listede ilk `limit` madde yazılır,
    kalanı tek sayaç satırıdır.

    Props:  items  [['name' => ..., 'href' => ...|null]]
            label  Listenin adı (zorunlu)
            more   Kalan madde sayacı metni (`:count` ile çağıran verir, örn. "+:count modül daha"; sayı yerel biçimlenir; yalnız kalan varsa basılır)
            limit  Ayrı ayrı yazılan en çok madde sayısı (null = hepsi)
--}}
@use('Illuminate\Support\Number')

@props([
    'items' => [],
    'label',
    'more' => null,
    'limit' => null,
])

@php
    $shown = $limit === null ? $items : array_slice($items, 0, (int) $limit);
    $rest = count($items) - count($shown);
@endphp

@if ($items !== [])
    <ul {{ $attributes->merge(['class' => 'ui-plan-features', 'aria-label' => $label]) }}>
        @foreach ($shown as $item)
            <x-ui.icon-line as="li" icon="check" size="sm" tone="success">
                @if (filled($item['href'] ?? null))
                    <x-ui.link :href="$item['href']">{{ $item['name'] }}</x-ui.link>
                @else
                    <span>{{ $item['name'] }}</span>
                @endif
            </x-ui.icon-line>
        @endforeach
        @if ($rest > 0 && filled($more))
            <li class="ui-plan-more">{{ str_replace(':count', Number::format($rest, locale: app()->getLocale()), $more) }}</li>
        @endif
    </ul>
@endif
