{{--
    Özet satırı: etiket solda, değer sağda (ödeme kalemleri, ara toplam/indirim/vergi, genel toplam, çalışma saatleri). Tutar sütunu rakam genişliği
    sabit ve tek satırdır; sığmazsa değer alt satıra iner ve sağda kalır.
    Kullanım: <x-ui.summary-row label="Ara Toplam" value="100,00" />
              <x-ui.summary-row as="li" label="Pazartesi" value="09:00–18:00" :numeric="false" />
              <x-ui.summary-row definition emphasis label="Toplam" value="90,00" />   (<dl> içinde: <div><dt>…</dt><dd>…</dd></div>)
    Props: label  sol metin (zengin etiket gerekirse varsayılan yuva kullanılır); value  sağ metin (hazır biçimlenmiş tutar);
           as div (varsayılan) | li; definition  <dt>/<dd> basar (kapsayıcı <dl> olmalıdır); emphasis  genel toplam vurgusu (üst ayraç, bir basamak büyük);
           tone default | success (indirim); numeric  tablo rakamı + tek satır (varsayılan açık)
    Stil: `resources/css/ds/components/patterns.css` (bölüm 3).
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'label' => null,
    'value' => null,
    'as' => 'div',
    'definition' => false,
    'emphasis' => false,
    'tone' => 'default',
    'numeric' => true,
])

@php
    $tag = PrimitiveVariants::option('summary-row.as', $as);
    $tone = PrimitiveVariants::option('summary-row.tone', $tone);
    [$term, $detail] = $definition ? ['dt', 'dd'] : ['span', 'span'];
@endphp

<{{ $tag }} {{ $attributes->merge([
    'class' => 'ui-summary-row',
    'data-numeric' => $numeric ? true : null,
    'data-emphasis' => $emphasis ? true : null,
    'data-tone' => $tone === 'success' ? 'success' : null,
]) }}>
    <{{ $term }}>{{ $slot->isEmpty() ? $label : $slot }}</{{ $term }}>
    <{{ $detail }}>{{ $value }}</{{ $detail }}>
</{{ $tag }}>
