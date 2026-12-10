<?php

/*
| Canlı izleme panosu ve halka açık durum sayfası: sayfa, olay, abonelik, e-posta ve yönetim metinleri.
*/

return [
    'status' => [
        'operational' => 'Çalışıyor',
        'degraded' => 'Performans Düşüklüğü',
        'partial_outage' => 'Kısmi Kesinti',
        'major_outage' => 'Büyük Kesinti',
        'maintenance' => 'Bakımda',
    ],
    'page' => [
        'title' => 'Sistem Durumu',
        'description' => ':site hizmetlerinin anlık durumu, son 90 günün kesinti geçmişi ve bakım duyuruları.',
    ],
    'maintenance' => [
        'generic' => 'Hizmetlerimizi iyileştirmek için planlı bakım yapılacaktır.',
        'title' => 'Planlı Bakım',
    ],
    'incident' => [
        'titles' => [
            'down' => 'Hizmet Kesintisi',
            'degraded' => 'Performans Düşüklüğü',
            'stale' => 'Hizmet Bağlantısında Sorun',
            'flapping' => 'Kararsız Hizmet Davranışı',
            'up' => 'Hizmet Olayı',
            'pending' => 'Hizmet Olayı',
            'paused' => 'Hizmet Olayı',
            'maintenance' => 'Bakım Çalışması',
        ],
        'stages' => [
            'investigating' => 'İnceleniyor',
            'identified' => 'Neden Belirlendi',
            'monitoring' => 'İzleniyor',
            'resolved' => 'Çözüldü',
        ],
        'kinds' => [
            'investigating' => 'İnceleniyor',
            'identified' => 'Neden Belirlendi',
            'monitoring' => 'İzleniyor',
            'resolved' => 'Çözüldü',
            'note' => 'Not',
        ],
    ],
    'mail' => [
        'subject' => [
            'confirm' => ':site durum sayfası aboneliğinizi onaylayın',
            'incident_published' => ':site: yeni olay bildirimi',
            'incident_update' => ':site: olay güncellemesi',
            'incident_resolved' => ':site: olay çözüldü',
            'maintenance' => ':site: planlı bakım duyurusu',
        ],
        'heading' => [
            'confirm' => ':site Durum Bildirimleri',
            'incident_published' => 'Yeni olay bildirildi',
            'incident_update' => 'Olay güncellendi',
            'incident_resolved' => 'Olay çözüldü',
            'maintenance' => 'Planlı bakım duyurusu',
        ],
        'confirm_body' => ':site durum bildirimlerine abone olmak için bir istek aldık. Aboneliği başlatmak için aşağıdaki düğmeye tıklayın.',
        'confirm_button' => 'Aboneliği Onayla',
        'confirm_ignore' => 'Bu isteği siz yapmadıysanız bu e-postayı yok sayabilirsiniz; onaylamadığınız sürece bildirim almazsınız.',
        'view_incident' => 'Olay Ayrıntılarını Görüntüle',
        'view_status' => 'Durum Sayfasını Görüntüle',
        'footer' => ':site durum sayfasına abone olduğunuz için bu iletiyi aldınız.',
        'unsubscribe' => 'Abonelikten Çık',
    ],
    'components' => [
        'license_api' => [
            'name' => 'Lisans API',
            'description' => 'Lisans etkinleştirme ve doğrulama hizmeti.',
        ],
        'update_delivery' => [
            'name' => 'Güncelleme Dağıtımı',
            'description' => 'Yeni sürüm paketlerinin indirilmesi.',
        ],
        'website' => [
            'name' => 'Web Sitesi',
            'description' => 'Herkese açık web sitesi ve müşteri alanı.',
        ],
        'support' => [
            'name' => 'Destek',
            'description' => 'Destek talepleri ve e-posta iletişimi.',
        ],
    ],
    'groups' => [
        'platform' => 'Platform Hizmetleri',
    ],
    'checks' => [
        'LicenseApiCheck' => 'Lisans API denetimi',
        'UpdateDeliveryCheck' => 'Güncelleme dağıtımı denetimi',
        'WebsiteCheck' => 'Web sitesi denetimi',
        'SupportCheck' => 'Destek denetimi',
    ],
    'console' => [
        'refreshed' => 'Durum sayfası bileşenleri değerlendirildi; durumu değişen: :changed.',
    ],
    'panel' => [
        'live' => [
            'navigation' => 'Canlı Durum Panosu',
            'title' => 'Canlı Durum Panosu',
            'description' => 'Kurulum durumları değiştiği anda güncellenir; bağlantı koparsa pano kendiliğinden yoklamaya geçer.',
            'connected' => 'Canlı',
            'polling' => 'Yenileniyor (:seconds sn)',
            'strip_label' => 'Durum özeti',
            'attention' => 'Dikkat Gerektirenler',
            'open_incidents' => 'Açık olay sayısı: :count',
            'all_clear' => 'Dikkat gerektiren kurulum yok.',
            'feed' => 'Son Durum Geçişleri',
            'feed_empty' => 'Henüz durum geçişi kaydedilmedi.',
        ],
        'components' => [
            'model' => 'Durum Bileşeni',
            'plural' => 'Durum Bileşenleri',
            'none' => 'Yok',
            'sections' => [
                'content' => 'İçerik',
                'behavior' => 'Davranış',
            ],
            'fields' => [
                'name' => 'Ad',
                'description' => 'Açıklama',
                'key' => 'Anahtar',
                'group_key' => 'Grup',
                'sort' => 'Sıra',
                'check_class' => 'İç Denetim',
                'status_override' => 'Elle Durum',
                'is_public' => 'Durum Sayfasında Göster',
                'state' => 'Denetim Sonucu',
            ],
            'help' => [
                'key' => 'Küçük harf, rakam ve alt çizgi; değişmez bir tanımlayıcıdır.',
                'group_key' => 'Aynı gruptaki bileşenler sayfada tek başlık altında toplanır.',
                'check_class' => 'Seçilirse durum her dakika otomatik belirlenir; boşsa yalnızca elle durum geçerlidir.',
                'status_override' => 'Doluyken denetim sonucu yerine bu durum gösterilir (bakım ya da bilinen olay için).',
                'is_public' => 'Kapalıysa bileşen yalnızca yönetim panelinde görünür.',
            ],
        ],
    ],
    'tracker_issues' => '{1} Son :days günün 1 gününde sorun kaydedildi.|[2,*] Son :days günün :count gününde sorun kaydedildi.',
];
