{{--
    Tooltip: odak/üzerine gelme ile görünen kısa ipucu (yalnız düz metin; etkileşimli içerik için popover/hover-card).
    CSS ile çalışır (JS'siz): üzerine gelince ya da klavye odağında görünür, tetikleyiciden ayrılınca gizlenir.
    Sunucuda: ipucuna benzersiz id verilir ve tetikleyici (ilk düğme/bağlantı/alan) aria-describedby ile bağlanır; JS'siz de ekran okuyucu eşleşmeyi bilir.
    JS iyileştirmesi: Esc ile kapatma (WCAG 1.4.13); tetikleyici slot'ta ilk öğe değilse aria-describedby'ı JS tamamlar.
    Kullanım:  <x-ui.tooltip text="Panoya kopyala" placement="top"> <x-ui.button size="icon-sm" icon="clipboard" label="Kopyala" /> </x-ui.tooltip>
    Props:     text       ipucu metni (zorunlu)
               placement  top (varsayılan) | bottom | left | right
               id         isteğe bağlı; verilmezse metinden türetilen benzersiz kimlik kullanılır
    Not:       Tetikleyici odaklanabilir olmalıdır (düğme/bağlantı); değilse JS kapsayıcıyı odaklanabilir yapar.
--}}
@props([
    'text',
    'placement' => 'top',
    'id' => null,
])

@php
    $placement = \App\Support\DesignSystem\OverlayStyle::tooltipPlacement($placement);
    $hintId = \App\Support\DesignSystem\SectionIds::make($text, $id ?: 'tip-'.substr(md5($text), 0, 8));

    // Tetikleyici slot'un ilk öğesiyse (düğme/bağlantı/alan) aria-describedby sunucuda eklenir; zaten varsa dokunulmaz.
    $trigger = (string) $slot;
    if (preg_match('/^\s*<(?:button|a|input|select|textarea)(?=[\s>\/])[^>]*>/i', $trigger, $opening) === 1
        && ! str_contains(strtolower($opening[0]), 'aria-describedby')) {
        $trigger = preg_replace('/^(\s*<(?:button|a|input|select|textarea))(?=[\s>\/])/i', '$1 aria-describedby="'.e($hintId).'"', $trigger, 1);
    }
@endphp

<span {{ $attributes->class(['ui-tooltip']) }} data-placement="{{ $placement }}" x-data="uiHint">
    {!! $trigger !!}
    <span role="tooltip" id="{{ $hintId }}" class="ui-tooltip-content" data-ui-hint-content>{{ $text }}</span>
</span>
