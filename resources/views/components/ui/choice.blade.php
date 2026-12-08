{{--
    Seçim denetimi çekirdeği (onay kutusu, radyo, anahtar): checkbox/radio/switch bileşenleri bu dosyayı kullanır; doğrudan çağrılmaz.
    Props: type checkbox|radio; control denetim sınıfı (ui-checkbox, ui-radio, ui-switch); role ek rol (switch); label; description; invalid;
           indeterminate karışık durum (Alpine iyileştirmesi).
    Etiket `label` prop'u ya da varsayılan yuva (bağlantılı zengin metin) olarak verilir.
    Etiket varsa `class` etiket satırına, yoksa denetime uygulanır.
    Dokunma alanı: etiketli denetimde hedef satırın tamamıdır (`.ui-choice`, parmakla en az 44px); input'a `hit-area` EKLENMEZ, aksi halde
    görünmez alanlar alt alta satırlarda komşu kutunun üstüne biner. Yalnız etiketsiz (tek başına) denetim `hit-area` taşır.
    <x-ui.field for="..."> içinde id eşleşirse yardım/hata metni denetime otomatik bağlanır (aria-describedby, aria-invalid).
--}}
@aware(['for' => null, 'help' => null, 'error' => null])

@props([
    'type' => 'checkbox',
    'control' => 'ui-checkbox',
    'role' => null,
    'label' => null,
    'description' => null,
    'invalid' => false,
    'indeterminate' => false,
])

@php
    $aria = \App\Support\DesignSystem\FieldAria::attributes($attributes, $for, $help, $error, $invalid);
    $content = filled($label) ? e($label) : trim((string) $slot);
    $labelled = $content !== '';
    $input = $attributes
        ->except(['class', 'aria-describedby'])
        ->merge([
            'type' => $type,
            'role' => $role,
            'class' => $labelled ? $control : trim($control.' hit-area '.$attributes->get('class')),
            ...$aria,
            'x-data' => $indeterminate ? 'checkboxIndeterminate' : null,
        ]);
@endphp

@if ($labelled)
    <label {{ $attributes->only('class')->merge(['class' => 'ui-choice']) }}>
        <input {{ $input }}>
        <span class="ui-choice-text">
            {{-- İçerik ya kaçışlanmış `label` metni ya da çağıranın yuvasıdır. --}}
            <span class="ui-choice-label">{!! $content !!}</span>
            @if (filled($description))
                <span class="ui-choice-desc">{{ $description }}</span>
            @endif
        </span>
    </label>
@else
    <input {{ $input }}>
@endif
