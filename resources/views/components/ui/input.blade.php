{{--
    Metin girdisi (yerel <input>). Kullanım: <x-ui.input id="ad" name="ad" type="text" placeholder="Ad Soyad" required />
    Props: type (text, email, tel, search, password, url, number, date, file ...); size sm 28px | md 32px | lg 36px; invalid  hata durumu.
    Diğer tüm nitelikler (id, name, value, autocomplete, inputmode, enterkeyhint ...) doğrudan <input>'a geçer. Mobil klavye ipuçları türden türetilir
    (e-posta/url: `inputmode`, `autocapitalize="none"`, `spellcheck="false"`; tel: `inputmode="tel"`; search: `enterkeyhint="search"`); açıkça verilen değer önceliklidir.
    `autocomplete` HER ZAMAN verilmelidir (WCAG 1.3.5): ad, e-posta, `current-password`/`new-password`, `one-time-code`; kimlik alanlarında `off` yazılmaz.
    <x-ui.field for="..."> içinde id eşleşirse yardım/hata metni otomatik bağlanır. Yazı 16px: iOS odak yakınlaştırması olmaz.
--}}
@aware(['for' => null, 'help' => null, 'error' => null, 'required' => false])

@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'type' => 'text',
    'size' => 'md',
    'invalid' => false,
])

@php
    $size = PrimitiveVariants::for('input')->size($size);
    // Türe göre mobil klavye ve otomatik düzeltme ipuçları (çağıranın verdiği nitelik bunları ezer).
    $hints = match ($type) {
        'email' => ['inputmode' => 'email', 'autocapitalize' => 'none', 'spellcheck' => 'false'],
        'url' => ['inputmode' => 'url', 'autocapitalize' => 'none', 'spellcheck' => 'false'],
        'tel' => ['inputmode' => 'tel'],
        'search' => ['enterkeyhint' => 'search'],
        default => [],
    };
    // Alan içinde ve id eşleşiyorsa yardım/hata metnini ve hata durumunu devral (tek kaynak: FieldAria).
    $aria = \App\Support\DesignSystem\FieldAria::attributes($attributes, $for, $help, $error, $invalid);
    $aria['required'] = \App\Support\DesignSystem\FieldAria::required($attributes, $for, (bool) ($required ?? false));
@endphp

<input {{ $attributes->except('aria-describedby')->merge([
    'type' => $type,
    'class' => 'ui-input',
    'data-size' => $size,
    ...$hints,
    ...$aria,
]) }}>
