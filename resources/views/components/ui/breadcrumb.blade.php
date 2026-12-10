{{--
    Sayfa yolu (breadcrumb): `<nav>` + sıralı liste; ayraçlar öğeler arasında ayrı, ekran okuyucudan gizli liste öğeleridir. Son öğe geçerli sayfadır
    (bağlantısız, `aria-current="page"`). Dar ekranda yalnız son iki öğe görünür; önce "…" belirtilir (gizlenen basamaklar ekran okuyucuya açık kalır).

    Props: items      [ {label, href, hint?, menu?} ] sırayla ana sayfadan geçerli sayfaya; son öğenin href'i yoksa bağlantı basılmaz
                      `hint` görsel olarak gizli ek metindir (bağlantı adı "etiket ipucu" olur)
                      `menu` [ {label, href} ] verilirse öğe, o basamağın kardeş sayfalarını açan açılır menü olur (bağlantı yerine)
           separator  dot (nokta, varsayılan) | chevron (sağ ok)
           label      bölgenin adı (varsayılan "Sayfa Yolu")
    Not: BreadcrumbList JSON-LD'si SEO katmanının işidir; bu bileşen yalnız görünümü basar.
    Stil: `resources/css/ds/components/navigation.css`.
--}}
@use('App\Support\DesignSystem\DataVariants')

@props([
    'items' => [],
    'separator' => 'dot',
    'label' => null,
])

@php
    $items = collect($items)->values();
    $last = $items->count() - 1;
    $separator = DataVariants::option('breadcrumb.separator', $separator);
    $mark = $separator === 'chevron' ? \Illuminate\Support\Facades\Blade::render('<x-ui.icon name="chevron-right" size="sm" />') : '<span class="ui-breadcrumb-dot"></span>';
    $menuScope = 'breadcrumb-'.substr(md5($items->toJson()), 0, 8);
@endphp

@if ($items->isNotEmpty())
    <nav {{ $attributes->merge(['class' => 'ui-breadcrumb']) }} aria-label="{{ $label ?? __('ds.breadcrumb') }}">
        <ol class="ui-breadcrumb-list" data-separator="{{ $separator }}">
            @if ($items->count() > 2)
                {{-- Yalnız dar ekranda görünür: gizlenen üst basamakların yerini tutar --}}
                <li class="ui-breadcrumb-ellipsis" role="presentation" aria-hidden="true"><x-ui.icon name="ellipsis-horizontal" size="sm" /></li>
                <li class="ui-breadcrumb-separator ui-breadcrumb-ellipsis" role="presentation" aria-hidden="true">{!! $mark !!}</li>
            @endif

            @foreach ($items as $index => $item)
                <li class="ui-breadcrumb-item">
                    @if ($index === $last || blank(data_get($item, 'href')))
                        <span class="ui-breadcrumb-current" title="{{ data_get($item, 'label') }}" @if ($index === $last) role="link" aria-disabled="true" aria-current="page" @endif>{{ data_get($item, 'label') }}</span>
                    @elseif (filled(data_get($item, 'menu')))
                        <x-ui.dropdown-menu :id="$menuScope.'-'.$index" size="sm" chevron>
                            <x-slot:trigger>{{ data_get($item, 'label') }}</x-slot:trigger>
                            @foreach (data_get($item, 'menu') as $entry)
                                <x-ui.dropdown-item :href="data_get($entry, 'href')">{{ data_get($entry, 'label') }}</x-ui.dropdown-item>
                            @endforeach
                        </x-ui.dropdown-menu>
                    @else
                        <x-ui.nav.link :item="$item" class="ui-breadcrumb-link press hit-area">{{ data_get($item, 'label') }}@if (filled(data_get($item, 'hint')))<span class="ui-sr-only"> {{ data_get($item, 'hint') }}</span>@endif</x-ui.nav.link>
                    @endif
                </li>
                @if ($index !== $last)
                    <li class="ui-breadcrumb-separator" role="presentation" aria-hidden="true">{!! $mark !!}</li>
                @endif
            @endforeach
        </ol>
    </nav>
@endif
