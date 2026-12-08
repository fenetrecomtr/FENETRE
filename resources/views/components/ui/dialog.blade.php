{{--
    Dialog (modal pencere): yerel <dialog> + showModal(); odak tuzağı, Esc ve geri odak tarayıcıdan gelir.
    Açma: <x-ui.overlay-trigger for="{id}">; kapatma: <form method="dialog">. JS'siz çalışma, tarayıcının Invoker Commands
    (commandfor/command) desteğine bağlıdır (Chrome 135+, Safari 26.2+, Firefox 144+); eski tarayıcıda açma/kapatmayı betik tamamlar.
    İlk odak: gövdede `autofocus` taşıyan öğe varsa ona, yoksa betik gövdedeki ilk giriş alanına verir (kapatma düğmesine değil).
    Taşan ve odaklanabilir içeriği olmayan gövde JS ile klavyeyle kaydırılabilir adlı bölge olur; çok kısa görünümde panelin tamamı kayar.
    Kullanım:  <x-ui.dialog id="kayit" title="Başlık" description="Kısa açıklama" size="md">
                   İçerik
                   <x-slot:footer> ...düğmeler... </x-slot:footer>
               </x-ui.dialog>
    Props:     id           zorunlu (tetikleyici ve aria bağları için)
               title        başlık (ya da <x-slot:title>); verilmezse aria-label kullanılmalıdır
               description  açıklama (ya da <x-slot:description>)
               size         sm 22rem | md 28rem (varsayılan) | lg 40rem
               side         null (ortada) | right | left | top | bottom: çekmece (sheet) kipi
               role         dialog (varsayılan) | alertdialog
               dismissible  false ise kapatma düğmesi ve dış alan tıklaması kapatmaz
               escapable    false ise Esc de kapatmaz; kaydedilmemiş form gibi durumlar için (kapatma yalnız bir eylemle olur). Varsayılan true
               adaptive     true ve side right|left ise dar ekranda (sm altı) alttan açılır; geniş ekranda `side` kenarında kalır
               open         true ise sayfa açılınca kendiliğinden açılır (yalnız betikle; JS'siz içerik görünmez, kritik içerik için sayfa içi yedek koyun)
--}}
@props([
    'id',
    'title' => null,
    'description' => null,
    'size' => 'md',
    'side' => null,
    'role' => 'dialog',
    'dismissible' => true,
    'escapable' => true,
    'adaptive' => false,
    'open' => false,
])

@php
    $contract = \App\Support\DesignSystem\OverlayStyle::dialog();
    $size = $contract->size($size);
    $side = \App\Support\DesignSystem\OverlayStyle::side('x-ui.dialog', $side);
    $role = $contract->variant($role);
    $titleId = $id.'-title';
    $descriptionId = $id.'-description';
    $hasTitle = filled((string) $title);
    $hasDescription = filled((string) $description);
    $hasFooter = isset($footer) && trim((string) $footer) !== '';
    $closeLabel = __($side ? 'ds_overlays.sheet_close' : 'ds_overlays.dialog_close');

    // Pencere adsız kalmasın: başlık ya da aria-label/aria-labelledby gerekir (üretimde sessiz, diğer ortamlarda raporlanır).
    if (! $hasTitle && blank($attributes->get('aria-label')) && blank($attributes->get('aria-labelledby')) && ! app()->isProduction()) {
        report(new \LogicException('x-ui.dialog['.$id.']: pencerenin erişilebilir adı yok; `title` ya da `aria-label` verin.'));
    }
@endphp

<dialog
    id="{{ $id }}"
    {{ $attributes->class(['ui-dialog', 'ui-sheet' => $side]) }}
    data-size="{{ $size }}"
    @if ($side) data-side="{{ $side }}" @endif
    data-dismissible="{{ $dismissible ? 'true' : 'false' }}"
    @unless ($escapable) data-escapable="false" @endunless
    @if ($side && $adaptive) data-adaptive @endif
    @if ($hasTitle) data-scroll-label="{{ __('ds_overlays.scroll_region', ['title' => $title]) }}" @endif
    @if ($open) data-open-on-load @endif
    @if ($role === 'alertdialog') role="alertdialog" @endif
    @if ($hasTitle) aria-labelledby="{{ $titleId }}" @endif
    @if ($hasDescription) aria-describedby="{{ $descriptionId }}" @endif
    x-data="uiDialog"
>
    <div class="ui-dialog-panel">
        @if ($hasTitle || $hasDescription || $dismissible)
            <div class="ui-dialog-header">
                <div class="ui-dialog-heading">
                    @if ($hasTitle)
                        <h2 id="{{ $titleId }}" class="ui-dialog-title">{{ $title }}</h2>
                    @endif
                    @if ($hasDescription)
                        <p id="{{ $descriptionId }}" class="ui-dialog-description">{{ $description }}</p>
                    @endif
                </div>

                @if ($dismissible)
                    {{-- method="dialog": JS olmadan da pencereyi kapatır. --}}
                    <form method="dialog">
                        <x-ui.button type="submit" variant="ghost" size="icon-sm" icon="x-mark" :label="$closeLabel" class="ui-dialog-close" />
                    </form>
                @endif
            </div>
        @endif

        <div class="ui-dialog-body">{{ $slot }}</div>

        @if ($hasFooter)
            <div class="ui-dialog-footer">{{ $footer }}</div>
        @endif
    </div>
</dialog>
