{{--
    Toaster: toast bölgesi. Sayfada TEK kez, layout içinde bulunur.
    Sunucu tarafı: flash verisi $toasts ile gelir. İstemci tarafı: JS, bu bölgeye `ui:toast` olayıyla toast ekler:
        document.dispatchEvent(new CustomEvent('ui:toast', { detail: { variant: 'success', title: '...', description: '...', action: { label: '...', href: '/...' } } }))
    Livewire: $this->dispatch('ui:toast', variant: 'success', title: '...') aynı olayı üretir.
    Duyuru: sayfayla birlikte basılan iki kalıcı boş canlı bölge (kibar `status`, ivedi `alert`) kullanılır; metin bir tik sonra
    yazılır. Bilgi ve başarı toast'ı süre dolunca kapanır (süre `--duration-toast`); uyarı, hata ve eylemli toast kapatılana
    kadar durur. Süre metnin uzunluğuna göre uzar (4 sn + karakter başına 60 ms; en az token süresi) ve sekme gizliyken akmaz; aynı
    toast art arda eklenmez; en fazla 4 geçici ve 6 kalıcı toast görünür (kalıcı toast yalnız bu sınır aşılınca eskiden düşer).
    Genel sitede kalıcı bir bildirim merkezi yoktur: kalıcı olması gereken hata sayfa içi uyarıyla da gösterilir.
    Klavye: F8 odağı toast bölgesine götürür, bölgedeyken geri getirir.
    JS ile bölge üst katmana (popover="manual") alınır. Modal pencere açıkken belgenin kalanı etkisiz olduğundan toast'lar o
    pencerenin içindeki bölgede gösterilir (tıklanabilir/odaklanabilir kalır) ve pencere kapanınca ana bölgeye taşınır. JS'siz: sabit konumlu bölge.
    Kullanım:  <x-ui.toaster :toasts="session('toasts', [])" />
    Props:     toasts  her biri [variant, title, description, duration, action] anahtarlı dizi listesi
--}}
@props([
    'toasts' => [],
])

<div {{ $attributes->class(['ui-toaster']) }} role="region" aria-label="{{ __('ds_overlays.toasts_label') }}" aria-keyshortcuts="F8" tabindex="-1" x-data="uiToaster">
    <div class="ui-sr-only" role="status" aria-live="polite" aria-atomic="false" data-ui-toast-live="polite"></div>
    <div class="ui-sr-only" role="alert" aria-live="assertive" aria-atomic="false" data-ui-toast-live="assertive"></div>

    @foreach ($toasts as $toast)
        <x-ui.toast
            :variant="$toast['variant'] ?? 'default'"
            :title="$toast['title'] ?? null"
            :description="$toast['description'] ?? null"
            :duration="$toast['duration'] ?? null"
            :action="$toast['action'] ?? null"
        />
    @endforeach

    <template data-ui-toast-template>
        <x-ui.toast :template="true" />
    </template>
</div>
