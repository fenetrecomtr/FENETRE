{{--
    Sekme paneli (SSR'de role=tabpanel taşır; bölüm landmark'ı olmaz). Props: tab (zorunlu; trigger'ın `tab` değeri ile eşleşir). Sıra, trigger sırasıyla aynı olmalıdır.
    İçeriği odaklanabilir bir öğeyle BAŞLAMAYAN panel Tab sırasına alınır (`tabindex=0`; ARIA sekme deseni): klavye kullanıcısı sekmeden
    içeriğe geçebilir. Aynı kuralı `uiTabs` çalışma anında (dinamik içerik) yeniden uygular.
--}}
@aware(['name'])

@props(['tab'])

@php
    $startsFocusable = preg_match('/^\s*(?:<!--.*?-->\s*)*<(?:a\b[^>]*\shref=|button\b|input\b(?![^>]*type="hidden")|select\b|textarea\b|summary\b)/is', (string) $slot) === 1;
@endphp

<section {{ $attributes->merge(['class' => 'ui-tabs-panel', 'role' => 'tabpanel', 'id' => $name.'-panel-'.$tab, 'aria-labelledby' => $name.'-tab-'.$tab.'-label']) }} @unless ($startsFocusable) tabindex="0" @endunless>{{ $slot }}</section>
