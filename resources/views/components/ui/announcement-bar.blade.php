{{--
    Duyuru bandı: üst çubuğun üstünde tek satırlık, panelden yönetilen duyuru. Metin, bağlantı ve kapatılabilirlik dışarıdan gelir.
    JS'siz tam görünür (kapatma düğmesi yalnız JS varken çıkar; yeri baştan ayrıldığı için metin kaymaz); kapatma tarayıcıda saklanır
    ve yalnız `announcementId` değişince (duyuru düzenlenince) yeniden görünür. Kapatılmış duyurunun hiç boyanmaması için sayfa düzeni
    `<head>` içine `site.chrome.announcement-boot` betiğini basar.

    Props: text         duyuru metni (zorunlu)
           href         doluysa metin bağlantıdır · target / rel bağlantı öznitelikleri (yeni sekme için)
           dismissible  kapatma düğmesi gösterilsin mi
           announcementId  içerik özeti; kapatma kaydının anahtarı (HTML `id` değildir)
           label        bölgenin erişilebilir adı (verilmezse bölge işaretlenmez) · dismissLabel  kapatma düğmesinin adı (varsayılan: ds.close)
--}}
@props([
    'text',
    'href' => null,
    'target' => null,
    'rel' => null,
    'dismissible' => false,
    'announcementId' => '',
    'label' => null,
    'dismissLabel' => null,
])

{{-- Yeni sekmede açılan bağlantı dış bağlantı sözleşmesini alır: güvenli `rel` ve ekran okuyucuya "yeni sekmede açılır" notu. --}}
@php($newTab = $target === '_blank')

<div {{ $attributes->merge(['class' => 'ui-announcement']) }} @if (filled($label)) role="region" aria-label="{{ $label }}" @endif x-data="announcementBar" data-announcement-id="{{ $announcementId }}">
    <div class="ui-announcement-inner">
        <p class="ui-announcement-message">
            @if (filled($href))
                <x-ui.nav.link :href="$href" :external="$newTab" class="ui-announcement-link press hit-area" :target="$target" :rel="$newTab ? ($rel ?: 'noopener noreferrer') : $rel">
                    {{ $text }}
                    <x-ui.icon name="arrow-right" size="sm" />
                </x-ui.nav.link>
            @else
                {{ $text }}
            @endif
        </p>

        @if ($dismissible)
            <x-ui.button variant="ghost" size="icon-sm" icon="x-mark" :label="$dismissLabel ?? __('ds.close')" class="ui-announcement-dismiss" data-announcement-dismiss data-pending="true" />
        @endif
    </div>
</div>
