{{--
    Sayfa üstü ileti bandı: işlem sonucu (`notice`, başarı) ve reddedilen gönderimin hata özeti. Alan hataları ayrıca ilgili alanın
    altında gösterilir; özet her iletiyi alanına bağlar (alanı olmayan genel hata düz satırdır).
    Veri: oturum flaş iletisi, doğrulama hataları (`$errors`) ve isteğe bağlı $errorFields (hata anahtarı => alan kimliği).
--}}
@if (session('notice'))
    <x-ui.alert variant="success">{{ session('notice') }}</x-ui.alert>
@endif

<x-ui.error-summary :errors="$errors" :fields="$errorFields ?? []" />
