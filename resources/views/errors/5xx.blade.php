{{-- Kendi sayfası olmayan `5xx` durum kodları için genel yedek (Laravel `4xx`/`5xx` görünümlerini durum kodu bulunamazsa kullanır). --}}
@include('errors.page', ['status' => $exception->getStatusCode()])
