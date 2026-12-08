{{--
    Form notu: formun başında "* ile işaretli alanlar zorunludur" açıklaması (WCAG 3.3.2). Alan etiketlerindeki yıldız (`x-ui.field required`) yalnız
    görseldir; bu not yıldızın anlamını söyler. Zorunlu alanlar çoğunluksa yıldız + bu not, isteğe bağlılar çoğunluksa yalnız "(İsteğe bağlı)" kullanın;
    aynı formda ikisini karıştırmayın.
    Kullanım: <x-ui.form-note />   ·   özel metin: <x-ui.form-note>Metin</x-ui.form-note>
--}}
<p {{ $attributes->merge(['class' => 'ui-field-help ui-form-note']) }}>{{ $slot->isNotEmpty() ? $slot : __('ds_primitives.required_note') }}</p>
