{{--
    Sheet (çekmece): kenardan kayan dialog. Kenar `side` ile seçilir; telefonda alttan, geniş ekranda yandan açılması için
    side="right|left" ile `adaptive` verilir (ya da doğrudan side="bottom").
    Kullanım:  <x-ui.sheet id="filtre" side="right" title="Filtreler"> İçerik <x-slot:footer>...</x-slot:footer> </x-ui.sheet>
    Props:     id, title, description, dismissible, escapable, adaptive, open: <x-ui.dialog> ile aynıdır; side right (varsayılan) | left | top | bottom
--}}
@props([
    'id',
    'side' => 'right',
    'title' => null,
    'description' => null,
    'dismissible' => true,
    'escapable' => true,
    'adaptive' => false,
    'open' => false,
])

<x-ui.dialog
    :id="$id"
    :side="$side"
    :title="$title"
    :description="$description"
    :dismissible="$dismissible"
    :escapable="$escapable"
    :adaptive="$adaptive"
    :open="$open"
    {{ $attributes }}
>
    {{ $slot }}

    @isset($footer)
        <x-slot:footer>{{ $footer }}</x-slot:footer>
    @endisset
</x-ui.dialog>
