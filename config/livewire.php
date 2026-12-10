<?php

/*
| Livewire ayarları: yalnız burada değiştirilenler yazılır, kalanı paket varsayılanıdır (Livewire'ın kendi yapılandırması
| bu dosyayla tek düzeyde birleştirilir; bu yüzden `temporary_file_upload` bloğu eksiksiz yazılmıştır).
*/

return [

    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => null,
        'directory' => null,
        // Oturumsuz ziyaretçilerin destek formundan geçici dosya yağdırmasını sınırlar (paket varsayılanı dakikada 60 idi).
        'middleware' => 'throttle:20,1',
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],

];
