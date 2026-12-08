{{--
    Fatura bilgisi değişti uyarısı: fatura e-postası ya da vergi numarası portaldan değişince ESKİ adrese ve hesap e-postasına gider.
    Yeni değerler e-postada yazılmaz (bağlantıyı ele geçiren biri değiştirmişse sızmasın).
    Veri: $brand.
--}}
<x-mail::message>
# {{ __('site_customer_area.mail.profile_changed.title') }}

{{ __('site_customer_area.mail.profile_changed.intro', ['brand' => $brand]) }}

<x-mail::panel>
{{ __('site_customer_area.mail.profile_changed.notice') }}
</x-mail::panel>
</x-mail::message>
