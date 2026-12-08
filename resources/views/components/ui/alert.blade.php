{{--
    Uyarı yüzeyi (satır içi bildirim; toast değildir). Props:
        variant      default | info | success | warning | destructive
        title        kalın başlık satırı (slot = açıklama metni)
        icon         varsayılan ikonu ezer (Heroicons adı); false ise ikon yok
        dismissible  true ise kapatma düğmesi eklenir; düğme yalnız JS varken görünür (JS'siz uyarı kalıcıdır)
        live         auto (varsayılan) | polite | off
    Anlam (`live`): auto = warning/destructive role="alert" (anında okunur), diğerleri role="status"; polite = hepsi role="status";
    off = rol yok (sayfa yüklenirken zaten görünen sabit uyarı: ARIA19 canlı bölgeyi dinamik güncelleme için ister, yükte duyurmaz).
    Sunucunun/Livewire'ın sonradan eklediği geri bildirimde auto/polite kullanın. Renk tek başına anlatmaz: ikon + ekran okuyucu ön eki vardır.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')
@use('App\Support\DesignSystem\StatusVariants')

@props([
    'variant' => 'default',
    'title' => null,
    'icon' => null,
    'dismissible' => false,
    'live' => 'auto',
])

@php
    $variant = PrimitiveVariants::for('alert')->variant($variant);
    $prefix = StatusVariants::prefix($variant);
    $iconName = $icon === false ? null : ($icon ?? StatusVariants::icon($variant, 'bell'));
    $live = PrimitiveVariants::option('alert.live', $live);
    $role = match (true) {
        $live === 'off' => null,
        $live === 'polite' => 'status',
        default => PrimitiveVariants::isAssertiveAlert($variant) ? 'alert' : 'status',
    };
@endphp

<div {{ $attributes->merge(['class' => 'ui-alert', 'data-variant' => $variant, 'role' => $role, 'x-data' => $dismissible ? 'uiDismissible' : null]) }}>
    @if ($iconName)
        <x-ui.icon :name="$iconName" class="ui-alert-icon" />
    @endif
    <div class="ui-alert-body">
        @if ($prefix !== null)
            <span class="ui-sr-only">{{ __('ds_data.labeled', ['label' => $prefix]) }}</span>
        @endif
        @if (filled($title))
            <p class="ui-alert-title">{{ $title }}</p>
        @endif
        @if ($slot->isNotEmpty())
            <div class="ui-alert-description">{{ $slot }}</div>
        @endif
    </div>
    @if ($dismissible)
        <x-ui.button variant="ghost" size="icon-sm" icon="x-mark" :label="__('ds.close')" class="ui-alert-close" hidden x-ref="close" x-on:click="dismiss" />
    @endif
</div>
