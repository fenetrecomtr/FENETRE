{{--
    Toast (geçici bildirim kartı). Genellikle <x-ui.toaster> içinden (sunucu flash verisi) ya da JS şablonundan üretilir;
    doğrudan <x-ui.toaster> içine de yazılabilir. Kart yalnız görseldir: ekran okuyucu duyurusu toaster'ın kalıcı canlı
    bölgelerindendir.
    Kullanım:  <x-ui.toast variant="success" title="Kaydedildi" description="Değişiklikler uygulandı." />
    Props:     variant      default | info | success | warning | destructive
               title        kısa başlık; description  isteğe bağlı açıklama
               duration     ms cinsinden otomatik kapanma süresi; 0 = kendiliğinden kapanmaz (yalnız JS ile; varsayılan süre token'dandır).
                            warning, destructive ve eylemli toast süre verilse de kendiliğinden kapanmaz.
               action       isteğe bağlı eylem bağlantısı: ['label' => ..., 'href' => ...]
               template     true ise tüm varyant ikonlarını basar (JS bu kalıptan kopyalar); doğrudan kullanılmaz
    Anlam: renk tek başına anlatmaz: ikon + ekran okuyucu ön eki (alert ile aynı StatusVariants tablosu).
--}}
@use('App\Support\DesignSystem\OverlayStyle')
@use('App\Support\DesignSystem\SafeHref')
@use('App\Support\DesignSystem\StatusVariants')

@props([
    'variant' => 'default',
    'title' => null,
    'description' => null,
    'duration' => null,
    'action' => null,
    'template' => false,
])

@php
    $variants = OverlayStyle::toast();
    $variant = $variants->variant($variant);
    $shown = $template ? $variants->variants : [$variant];
    $hasAction = $template || (filled(data_get($action, 'label')) && filled(data_get($action, 'href')));
@endphp

<div
    {{ $attributes->class(['ui-toast']) }}
    data-variant="{{ $variant }}"
    data-state="open"
    @if ($duration !== null) data-duration="{{ $duration }}" @endif
>
    <span class="ui-toast-icon">
        @foreach ($shown as $key)
            <x-ui.icon :name="StatusVariants::icon($key, 'bell')" size="lg" :data-icon="$key" />
        @endforeach
    </span>

    <div class="ui-toast-body">
        @foreach ($shown as $key)
            @if (($prefix = StatusVariants::prefix($key)) !== null)
                <span class="ui-sr-only" data-prefix="{{ $key }}">{{ __('ds_data.labeled', ['label' => $prefix]) }}</span>
            @endif
        @endforeach
        <p class="ui-toast-title" data-ui-toast-title>{{ $title }}</p>
        @if ($template || filled($description))
            <p class="ui-toast-description" data-ui-toast-description>{{ $description }}</p>
        @endif
        @if ($hasAction)
            <a class="ui-toast-action hit-area" href="{{ $template ? '#' : SafeHref::clean(data_get($action, 'href')) }}" data-ui-toast-action @if ($template) hidden @endif>{{ data_get($action, 'label') }}</a>
        @endif
    </div>

    {{-- Kapatma düğmesi yalnız JS etkinken görünür (CSS); JS'siz bilgi toast'ı süre sonunda kendiliğinden kaybolur. --}}
    <x-ui.button variant="ghost" size="icon-sm" icon="x-mark" :label="__('ds_overlays.toast_close')" class="ui-toast-close" data-ui-toast-close />
</div>
