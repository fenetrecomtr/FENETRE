<?php

/*
| Filament paket çevirisi geçersiz kılma: terminoloji tek kelime ("Parola"); lang/vendor mekanizmasıyla birleştirilir.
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
                'label' => 'Aşağı taşı',
            ],
            'move_up' => [
                'label' => 'Yukarı taşı',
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
                'label' => 'Paneli kapat',
            ],
        ],
        'custom_blocks' => [
            'actions' => [
                'delete' => [
                    'label' => 'Bloğu sil',
                ],
                'edit' => [
                    'label' => 'Bloğu düzenle',
                ],
            ],
            'no_search_results_message' => 'Aramanızla eşleşen blok yok.',
            'search_label' => 'Blok ara',
            'search_prompt' => 'Blok ara',
        ],
    ],
    'select' => [
        'actions' => [
            'clear' => [
                'label' => 'Seçimi temizle',
            ],
            'remove_option' => [
                'label' => ':label seçeneğini kaldır',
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
