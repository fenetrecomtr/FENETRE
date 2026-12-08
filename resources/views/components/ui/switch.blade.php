{{--
    Anahtar (aç/kapa). Kullanım: <x-ui.switch name="bildirim" label="E-posta Bildirimi" checked />
    Props: label; description; invalid. Yerel checkbox + role="switch": klavye (Space) ve ekran okuyucu tam, JS'siz çalışır.
    Etiket varsa `class` etiket satırına, yoksa anahtara uygulanır.
    Dokunma alanı: etiketliyse satırın tamamı (parmakla en az 44px), etiketsizse görünmez 44x44 (bkz. `x-ui.choice`).
    Bağlantı içeren etiket varsayılan yuvayla verilir.
--}}
@props([
    'label' => null,
    'description' => null,
    'invalid' => false,
])

<x-ui.choice type="checkbox" control="ui-switch" role="switch" :label="$label" :description="$description" :invalid="$invalid" {{ $attributes }}>{{ $slot }}</x-ui.choice>
