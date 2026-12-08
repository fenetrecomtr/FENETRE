{{--
    Çok satırlı metin (yerel <textarea>). Kullanım: <x-ui.textarea id="mesaj" name="mesaj" rows="4">Varsayılan metin</x-ui.textarea>
    Props: invalid  hata durumu; autosize  içeriğe göre büyür (CSS field-sizing; desteklemeyen tarayıcıda Alpine iyileştirmesi).
    Diğer nitelikler doğrudan <textarea>'ya geçer. <x-ui.field for="..."> içinde id eşleşirse yardım/hata otomatik bağlanır.
--}}
@aware(['for' => null, 'help' => null, 'error' => null, 'required' => false])

@props([
    'invalid' => false,
    'autosize' => false,
])

@php
    $aria = \App\Support\DesignSystem\FieldAria::attributes($attributes, $for, $help, $error, $invalid);
    $aria['required'] = \App\Support\DesignSystem\FieldAria::required($attributes, $for, (bool) ($required ?? false));
@endphp

<textarea {{ $attributes->except('aria-describedby')->merge([
    'rows' => 3,
    'class' => 'ui-textarea',
    'data-autosize' => $autosize ? true : null,
    'x-data' => $autosize ? 'textareaAutosize' : null,
    ...$aria,
]) }}>{{ $slot }}</textarea>
