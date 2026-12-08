{{--
    Onay (çerez) bandı: kararı tarayıcıda çerezle saklar, sayfayı yönlendirmez. Yalnızca iyileştirmedir: JS yoksa görünmez
    (karar kaydedilemeyeceği için). Karar `ds:consent` olayıyla duyurulur (detail.status: granted | denied); izleme betikleri
    bu olayı dinleyerek yüklenir. Sayfadaki `[data-consent-open]` düğmeleri (alt bilgi "Çerez Tercihleri") bandı yeniden açar:
    odak banda gider, karar ya da Esc sonrası düğmeye döner. Sabit bandın yüksekliği kaydırma payına ayrılır.

    Props: cookie       kararın saklandığı çerezin adı (config'den gelir) · policyHref çerez politikası sayfası (yoksa bağlantı basılmaz)
           title / description / accept / decline / policy   metinler (dışarıdan gelir)
           preview  true ise önizleme kipi: JS bağlanmaz, çerez okunmaz, bant gizlenmez ve konumlanmaz (yalnız stil rehberi içindir)
--}}
@props([
    'cookie',
    'policyHref' => null,
    'title',
    'description',
    'accept',
    'decline',
    'policy' => null,
    'preview' => false,
])

@php
    // Başlık kimliği çerez adından türer: bant (önizleme dahil) bir sayfada birden çok basılırsa kimlikler çakışmaz.
    $titleId = 'ui-consent-title-'.substr(md5($cookie.($preview ? '-preview' : '')), 0, 6);
@endphp

<section {{ $attributes->merge(['class' => 'ui-consent']) }} aria-labelledby="{{ $titleId }}" @if ($preview) data-preview @else x-data="consentBanner" data-cookie="{{ $cookie }}" hidden @endif>
    <div>
        <h2 id="{{ $titleId }}" class="ui-consent-title">{{ $title }}</h2>
        <p class="ui-consent-text">
            {{ $description }}
            @if (filled($policyHref) && filled($policy))
                <a class="ui-consent-policy" href="{{ \App\Support\DesignSystem\SafeHref::clean($policyHref) }}">{{ $policy }}</a>
            @endif
        </p>
    </div>

    <div class="ui-consent-actions">
        <x-ui.button size="sm" data-consent="granted">{{ $accept }}</x-ui.button>
        <x-ui.button size="sm" variant="outline" data-consent="denied">{{ $decline }}</x-ui.button>
    </div>
</section>
