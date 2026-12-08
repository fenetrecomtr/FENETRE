<?php

/*
|--------------------------------------------------------------------------
| Kurulum sırasında oluşturulan ilk yönetici
|--------------------------------------------------------------------------
| Değerler yalnızca .env dosyasından gelir; koda veya dokümana yazılmaz.
| Şifre veritabanına hash'lenerek kaydedilir.
*/

return [

    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
