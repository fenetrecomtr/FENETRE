{{--
    Alert dialog: geri alınamaz/önemli işlemler için onay penceresi (role="alertdialog").
    Dış alan tıklamasıyla kapanmaz; odak "vazgeç" düğmesinde başlar (kazara onay riskini azaltır).
    Kullanım:  <x-ui.alert-dialog id="sil" variant="destructive" title="Kaydı Sil" description="Bu işlem geri alınamaz."
                   confirm="Sil" form="sil-formu" />
    Onay eylemi (öncelik sırası):
        href   -> onay düğmesi bağlantı olur
        form   -> onay düğmesi o id'li formu gönderen submit düğmesi olur (form, pencerenin dışında kalır)
        (hiçbiri) -> pencere returnValue="confirm" ile kapanır; "close" olayından okunabilir
    Props:     id, title, description, variant (default | destructive), confirm (etiket), cancel (etiket), href, form
--}}
@props([
    'id',
    'title' => null,
    'description' => null,
    'variant' => 'default',
    'confirm' => null,
    'cancel' => null,
    'href' => null,
    'form' => null,
])

@php
    $confirmLabel = $confirm ?? __('ds.confirm');
    $cancelLabel = $cancel ?? __('ds.cancel');
    $confirmVariant = \App\Support\DesignSystem\OverlayStyle::alertDialog()->variant($variant);

    // Onay penceresi neyi onayladığını söylemelidir: açıklama yoksa ekran okuyucu yalnız başlığı duyar (üretimde sessiz).
    if (blank($description) && trim((string) $slot) === '' && ! app()->isProduction()) {
        report(new \LogicException('x-ui.alert-dialog['.$id.']: onay penceresinin açıklaması yok; `description` ya da içerik verin.'));
    }
@endphp

<x-ui.dialog
    :id="$id"
    size="sm"
    role="alertdialog"
    :dismissible="false"
    :title="$title"
    :description="$description"
    {{ $attributes }}
>
    {{ $slot }}

    <x-slot:footer>
        <form method="dialog">
            <x-ui.button type="submit" variant="outline" value="cancel" autofocus>{{ $cancelLabel }}</x-ui.button>
        </form>

        @if ($href)
            <x-ui.button :href="$href" :variant="$confirmVariant">{{ $confirmLabel }}</x-ui.button>
        @elseif ($form)
            <x-ui.button type="submit" :variant="$confirmVariant" :form="$form">{{ $confirmLabel }}</x-ui.button>
        @else
            <form method="dialog">
                <x-ui.button type="submit" :variant="$confirmVariant" value="confirm">{{ $confirmLabel }}</x-ui.button>
            </form>
        @endif
    </x-slot:footer>
</x-ui.dialog>
