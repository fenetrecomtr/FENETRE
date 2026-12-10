<?php

/*
| Temel bileşen metinleri (alan hatası, çip, avatar, ek dosya, dosya yükleme, karakter sayacı, fiyat, zorunlu alan notu, sayı artırıcı).
| Başlık ve düğme etiketleri tr ve en'de Başlık Büyük Harf kuralıyla yazılır; de, fr ve nl kendi yazım kuralındadır.
*/

return [
    'error_prefix' => 'Error:',
    'chip_remove' => 'Remove :label',
    'avatar_unknown' => 'User',
    'avatar_more' => ':count more',
    'error_summary_title' => 'Some fields in this form need your attention.',
    'captcha_load_error' => 'The security check could not be loaded. Check your connection and content blocker, then reload the page.',
    'attachments' => 'Attachments',
    'attachment_remove' => 'Remove Attachment: :name',
    'attachment_nth' => ':name (File :position)',
    'attachment_status' => [
        'uploading' => 'Uploading',
        'error' => 'Upload Failed',
    ],
    'upload' => [
        'uploading' => 'Uploading: :percent%',
        'done' => 'Files uploaded.',
        'failed' => 'The file could not be uploaded. Check the file type and size, then try again.',
        'choose' => 'Choose File',
        'choose_many' => 'Choose Files',
        'drop' => 'or drag files here',
        'rejected' => 'These files were not accepted (type or number): :names',
        'progress' => 'Upload Progress',
    ],
    'characters' => [
        'truncated' => 'The text was shortened to fit the limit.',
        'limit' => 'Up to :max characters.',
        'remaining' => 'Characters remaining: :count',
    ],
    'price_was' => 'Previous price:',
    'required_note' => 'Fields marked with * are required.',
    'stepper' => [
        'decrease' => 'Decrease',
        'increase' => 'Increase',
    ],
    'password' => [
        'show' => 'Show Password',
        'caps_lock' => 'Caps Lock is on.',
    ],
];
