<?php

/*
| Filament paket çevirisinin eksik anahtarları (paket bu dilde tamamlanmamış); Laravel'in lang/vendor mekanizmasıyla paket dosyasına eklenir.
| Denetim: php artisan lang:check --vendor
*/

return [
    'column_manager' => [
        'position' => 'Konum :position / :count.',
        'position_in_group' => ':group içinde konum :position / :count.',
        'reordered' => ':column, :position / :count konumuna taşındı.',
        'reordered_deferred' => ':column, :position / :count konumuna taşındı. Değişiklikleri kaydetmek için sütunları uygulayın.',
        'reordered_in_group' => ':column, :group içinde :position / :count konumuna taşındı.',
        'reordered_in_group_deferred' => ':column, :group içinde :position / :count konumuna taşındı. Değişiklikleri kaydetmek için sütunları uygulayın.',
        'actions' => [
            'move_up' => [
                'label' => ':column sütununu yukarı taşı',
            ],
            'move_down' => [
                'label' => ':column sütununu aşağı taşı',
            ],
        ],
    ],
    'columns' => [
        'editable' => [
            'saving' => 'Değişiklik kaydediliyor...',
            'saved' => 'Değişiklik kaydedildi.',
            'failure' => 'Kayıt doğrulanamadı. Yeniden denemeden önce sayfayı yenileyin.',
            'unavailable' => 'Bu öğe artık düzenlenemez.',
        ],
    ],
    'actions' => [
        'move_record_up' => [
            'label' => ':label öğesini yukarı taşı',
        ],
        'move_record_down' => [
            'label' => ':label öğesini aşağı taşı',
        ],
    ],
    'reordering' => [
        'position' => ':label, konum :position / :count.',
        'moved' => ':label, :position / :count konumuna taşındı.',
    ],
];
