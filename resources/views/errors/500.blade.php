{{-- 500 hata sayfası: görünümün tamamı `errors.page` içindedir; metin `ops_errors.500` dil dosyasındandır. --}}
@include('errors.page', ['status' => 500])
