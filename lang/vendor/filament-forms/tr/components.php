<?php

/*
| Filament paket çevirisi geçersiz kılma: terminoloji tek kelime ("Parola"), düğme ve etiketlerde Başlık Büyük Harf kuralı (B-26), sıralama/blok/seçim metinleri ve eksik anahtarların tamamlanması; lang/vendor mekanizmasıyla birleştirilir.
*/

return [
    'builder' => [
        'reordering' => [
            'item' => 'Blok',
            'position' => ':label, konum :position / :count',
            'moved' => ':label, :position / :count konumuna taşındı',
        ],
        'block_picker' => [
            'no_search_results_message' => 'Aramanızla eşleşen blok yok.',
            'search_prompt' => 'Blok ara',
        ],
    ],
    'checkbox_list' => [
        'required_description' => 'En az bir seçenek seçin.',
    ],
    'file_upload' => [
        'placeholder' => 'Yüklenmiş dosya yok',
    ],
    'key_value' => [
        'actions' => [
            'move_down' => [
                'label' => 'Aşağı Taşı',
            ],
            'move_up' => [
                'label' => 'Yukarı Taşı',
            ],
        ],
        'reordering' => [
            'row' => 'Satır',
            'position' => ':label, konum :position / :count',
            'moved' => ':label, :position / :count konumuna taşındı',
        ],
    ],
    'repeater' => [
        'reordering' => [
            'item' => 'Öğe',
            'position' => ':label, konum :position / :count',
            'moved' => ':label, :position / :count konumuna taşındı',
        ],
    ],
    'rich_editor' => [
        'actions' => [
            'close_panel' => [
                'label' => 'Paneli Kapat',
            ],
        ],
        'custom_blocks' => [
            'actions' => [
                'delete' => [
                    'label' => 'Bloğu Sil',
                ],
                'edit' => [
                    'label' => 'Bloğu Düzenle',
                ],
            ],
            'no_search_results_message' => 'Aramanızla eşleşen blok yok.',
            'search_label' => 'Blok Ara',
            'search_prompt' => 'Blok ara',
        ],
    ],
    'select' => [
        'actions' => [
            'clear' => [
                'label' => 'Seçimi Temizle',
            ],
            'remove_option' => [
                'label' => ':label Seçeneğini Kaldır',
            ],
            'create_option' => [
                'modal' => [
                    'actions' => [
                        'create_another' => [
                            'label' => 'Oluştur ve Yeni Oluştur',
                        ],
                    ],
                ],
            ],
        ],
        'error_message' => 'Seçenekler yüklenemedi. Lütfen yeniden deneyin.',
        'required_description' => 'Bir seçenek seçin.',
        'search_label' => 'Ara',
    ],
    'toggle_buttons' => [
        'required_description' => 'En az bir seçenek seçin.',
    ],
    'text_input' => [
        'actions' => [
            'hide_password' => [
                'label' => 'Parolayı Gizle',
            ],
            'show_password' => [
                'label' => 'Parolayı Göster',
            ],
        ],
    ],
];
