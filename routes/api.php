<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Oturumdaki kullanıcının kısa özeti. Şu an hiçbir arayüz Sanctum belirteci üretmez; yine de uç, ileride
| belirteç verilirse pasif/kilitli/silinmiş hesaba veri sızdırmasın diye panel erişim kuralını uygular,
| hız sınırı taşır ve yalnızca gerekli alanları döndürür.
*/
Route::get('/user', function (Request $request) {
    $user = $request->user();

    abort_unless($user instanceof User && $user->canAccessPanel(Filament::getPanel('admin')), 403);

    return $user->only(['public_id', 'name', 'locale']);
})->middleware(['auth:sanctum', 'throttle:60,1']);

// Sürümlü genel API ve alan uçları `routes/api/*.php` altındadır (v1.php, support-erp.php ...); her alan kendi dosyasını ekler.
foreach (glob(__DIR__.'/api/*.php') ?: [] as $apiFile) {
    require $apiFile;
}
