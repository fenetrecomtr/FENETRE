<?php

/*
| Tasarım sistemi veri bileşenleri (tablo, sayfalama, uyarı, zaman çizelgesi, kod bloğu vb.) metinleri.
| Çoğu ekran okuyucu etiketidir; başlık niteliğindekiler (içindekiler, etiketler) tr ve en'de Başlık Büyük Harf kuralıyla yazılır.
*/

return [
    'table_empty' => 'Gösterilecek kayıt yok.',
    'sort_by' => 'Sırala: :column',
    'page_number' => 'Sayfa :page',
    'pagination_range' => ':from–:to / :total',
    'pagination_label' => 'Sayfalama',
    'progress' => 'İlerleme',
    'trend_up' => 'Artış',
    'trend_down' => 'Düşüş',
    'trend_flat' => 'Değişim yok',
    'step_complete' => 'Tamamlandı',
    'step_current' => 'Devam ediyor',
    'step_upcoming' => 'Bekliyor',
    'alert_info' => 'Bilgi',
    'alert_success' => 'Başarılı',
    'alert_warning' => 'Uyarı',
    'alert_danger' => 'Hata',
    'labeled' => ':label:',
    'callout_note' => 'Not',
    'code_label' => 'Kod',
    'copy_failed' => 'Kopyalanamadı',
    'toc_title' => 'İçindekiler',
    'tag_list_label' => 'Etiketler',
    'loading' => 'Yükleniyor',
    'load_error' => 'Veriler yüklenemedi.',
    'retry' => 'Tekrar Dene',
    'tracker_hint' => 'Günleri ok tuşlarıyla gezebilirsiniz',
    'price_on_request' => 'Teklif Alın',
    'value_empty' => 'Belirtilmemiş',
    'tracker_legend' => 'Durum açıklaması',
    'tracker_state' => [
        'operational' => 'Çalışıyor',
        'degraded' => 'Kısıtlı',
        'partial-outage' => 'Kısmi Kesinti',
        'major-outage' => 'Kesinti',
        'maintenance' => 'Bakım',
        'no-data' => 'Veri Yok',
    ],
    'thread_side' => [
        'own' => 'Siz',
        'team' => 'Ekip',
    ],
    'thread_redacted' => 'Bu ileti kaldırıldı.',
];
