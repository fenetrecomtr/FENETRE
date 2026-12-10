<?php

/*
| Genel destek portalı (/support) ve herkese açık durum sayfası (/status) arayüz metinleri.
| Form alan adları ve doğrulama nitelikleri `support_portal` içinde, durum/olay/e-posta sözlüğü `monitoring_status` içindedir.
*/

return [
    'support' => [
        // Betik hazır olana dek kapalı duran gönder düğmesinin notu ve istek hatası iletileri.
        'script_wait' => 'Form hazırlanıyor. Düğme açılmazsa bağlantınızı kontrol edip sayfayı yenileyin; yazdıklarınız bu sayfada durur.',
        'request_error' => [
            'network' => 'İstek gönderilemedi. Bağlantınızı kontrol edip yeniden deneyin; yazdıklarınız duruyor.',
            'offline' => 'Çevrimdışısınız. Bağlantı geri gelince yeniden deneyin; yazdıklarınız duruyor.',
            'expired' => 'Sayfanın süresi doldu. Devam etmek için sayfayı yenileyin.',
            'throttled' => 'Kısa sürede çok fazla deneme yapıldı. Biraz bekleyip yeniden deneyin.',
            'server' => 'İşlem tamamlanamadı. Biraz sonra yeniden deneyin; yazdıklarınız duruyor.',
            'retry' => 'Yeniden Dene',
            'reload' => 'Sayfayı Yenile',
        ],
        'home' => [
            'title' => 'Destek Merkezi',
            'description' => 'Sorunuzu ya da talebinizi buradan iletin. Konuyu yazarken önerilen yardım makaleleri çoğu zaman hemen çözüm sunar.',
            'form' => [
                'title' => 'Destek Talebi Oluştur',
                'description' => 'Talebinizi ne kadar ayrıntılı yazarsanız o kadar hızlı yanıt veririz.',
                'optional' => 'İsteğe Bağlı Bilgiler',
                'help' => [
                    'subject' => 'Sorununuzu kısaca özetleyin.',
                    'body' => 'Ne yapmaya çalıştığınızı, ne olduğunu ve varsa hata iletisini yazın.',
                    'domain' => 'Sorunun yaşandığı alan adı, örneğin example.com.',
                    'license_key' => 'Doğrulanırsa talebiniz lisansınıza bağlanır; yanlışsa yok sayılır.',
                    'attachments' => 'En çok :count dosya eklenebilir. Güvenlik denetiminden geçmeyen dosyalar kabul edilmez.',
                ],
                'consent' => 'Kişisel verilerimin talebimi yanıtlamak amacıyla işlenmesini kabul ediyorum.',
                'submit' => 'Talebi Gönder',
                'noscript' => 'Bot doğrulaması JavaScript gerektirir. Formu göndermek için JavaScript’i etkinleştirin ya da talebinizi e-postayla iletin.',
            ],
            'suggestions' => [
                'title' => 'Önce Bunlara Bakın',
                'description' => 'Konunuzla ilgili şu makaleler sorununuzu çözebilir.',
                'dismiss' => 'İşe Yaramadı',
            ],
            'aside_label' => 'Yardım ve İletişim',
            'lookup' => [
                'title' => 'Taleplerimi Bul',
                'description' => 'E-posta adresinizi yazın; son taleplerinize ulaşabileceğiniz bir bağlantı gönderelim.',
                'submit' => 'Bağlantı Gönder',
                'sent' => 'Bu adrese kayıtlı bir talep varsa :hours saat geçerli bir bağlantı gönderdik. Gelen kutunuzu ve spam klasörünüzü kontrol edin.',
                'noscript' => 'Bot doğrulaması JavaScript gerektirir. Bağlantı istemek için JavaScript’i etkinleştirin.',
            ],
            'status' => [
                'title' => 'Sistem Durumu',
                'description' => 'Hizmetlerin anlık durumunu ve bakım duyurularını görüntüleyin.',
                'open' => 'Durum Sayfasını Aç',
            ],
            'contact' => [
                'title' => 'Diğer Yollar',
                'description' => 'Bize doğrudan da ulaşabilirsiniz.',
            ],
        ],
        'received' => [
            'title' => 'Talebiniz Alındı',
            'description' => 'Talebiniz destek ekibine ulaştı. Talep numaranızı ve takip bağlantınızı içeren bir e-posta kısa süre içinde gönderilir.',
            'reference' => 'Talep Numaranız',
            'next' => [
                'title' => 'Sırada Ne Var',
                'steps' => [
                    'confirm' => [
                        'title' => 'Onay E-postası',
                        'description' => 'Talep numaranızı ve takip bağlantınızı içeren bir e-posta alırsınız.',
                    ],
                    'review' => [
                        'title' => 'Ekip İncelemesi',
                        'description' => 'Destek ekibimiz talebinizi inceler ve gerekirse ek bilgi ister.',
                    ],
                    'reply' => [
                        'title' => 'Yanıt',
                        'description' => 'Yanıtlarımız e-postayla gelir; aynı bağlantıdan yazışmayı sürdürebilirsiniz.',
                    ],
                ],
            ],
            'rejected' => [
                'title' => 'Bazı Ekler Eklenemedi',
                'description' => 'Aşağıdaki dosyalar güvenlik denetiminden geçmediği için talebe eklenmedi.',
            ],
            'back' => 'Destek Merkezine Dön',
        ],
        'tickets' => [
            'title' => 'Taleplerim',
            'description' => 'Son :days gün içinde açtığınız talepler. Ayrıntı ve yazışma için bir talep seçin.',
            'columns' => [
                'number' => 'No',
                'subject' => 'Konu',
                'status' => 'Durum',
                'updated' => 'Son Güncelleme',
            ],
            'new' => 'Yeni Talep Oluştur',
            'empty' => [
                'title' => 'Talep Bulunamadı',
                'description' => 'Bu adrese ait yakın zamanda açılmış bir talep yok.',
            ],
        ],
        'ticket' => [
            'page_title' => 'Talep :number',
            'details' => 'Talep Bilgileri',
            'fields' => [
                'number' => 'Talep No',
                'status' => 'Durum',
                'type' => 'Tür',
                'opened' => 'Açılış',
                'updated' => 'Son Hareket',
            ],
            'conversation' => [
                'title' => 'Yazışma',
                'you' => 'Siz',
                'redacted' => 'Bu ileti gizlilik nedeniyle kaldırıldı.',
                'empty' => 'Bu talepte henüz görüntülenecek bir ileti yok.',
            ],
            'reply' => [
                'title' => 'Yanıt Yazın',
                'help' => 'Yanıtınız e-postayla destek ekibine iletilir.',
                'submit' => 'Yanıtı Gönder',
                'sent' => 'Yanıtınız gönderildi. En kısa sürede dönüş yapacağız.',
                'resolve' => 'Sorunum Çözüldü',
                'resolve_help' => 'Sorununuz giderildiyse talebi çözüldü olarak işaretleyebilirsiniz.',
            ],
            'status' => [
                'new' => 'Alındı',
                'open' => 'İnceleniyor',
                'pending' => 'Yanıtınız Bekleniyor',
                'on_hold' => 'Beklemede',
                'resolved' => 'Çözüldü',
                'closed' => 'Kapatıldı',
                'merged' => 'Kapatıldı',
            ],
        ],
        'csat' => [
            'title' => 'Memnuniyet Anketi',
            'description' => 'Deneyiminizi paylaşmanız hizmetimizi geliştirmemize yardımcı olur.',
            'ticket' => 'Talep :number',
            'question' => 'Talebinizin çözümünden ne kadar memnun kaldınız?',
            'scale' => [
                'low' => 'Hiç memnun değilim',
                'high' => 'Çok memnunum',
            ],
            'comment' => 'Yorumunuz',
            'comment_help' => 'En çok :max karakter.',
            'choose_rating' => 'Lütfen bir puan seçin.',
            'submit' => 'Puanı Gönder',
            'thanks' => [
                'title' => 'Teşekkür Ederiz',
                'description' => 'Geri bildiriminiz kaydedildi.',
                'badge' => 'Teşekkür',
            ],
            'invalid' => [
                'title' => 'Bağlantı Geçersiz',
                'description' => 'Bu anket bağlantısı geçersiz ya da süresi dolmuş.',
                'badge' => 'Geçersiz Bağlantı',
            ],
        ],
        'denied' => [
            'title' => 'Bu Bağlantıya Erişilemiyor',
            'description' => 'Bağlantı geçersiz, süresi dolmuş ya da iptal edilmiş olabilir. Aşağıdan e-posta adresinizle yeni bir bağlantı isteyebilirsiniz.',
        ],
    ],

    'status' => [
        'overall' => [
            'operational' => 'Tüm sistemler çalışıyor.',
            'degraded' => 'Bazı hizmetlerde performans düşüklüğü yaşanıyor.',
            'partial_outage' => 'Bazı hizmetlerde kesinti yaşanıyor.',
            'major_outage' => 'Hizmetlerde büyük bir kesinti yaşanıyor.',
            'maintenance' => 'Planlı bakım sürüyor.',
        ],
        'updated' => 'Son güncelleme: :time',
        'strip' => [
            'label' => 'Bileşen Durumu Özeti',
        ],
        'components' => [
            'title' => 'Hizmetler',
            'uptime' => ':percent çalışma süresi',
            'no_data' => 'Henüz ölçüm yok',
        ],
        'bars' => [
            'summary' => 'Son :days günün günlük durumu',
            'older' => ':days gün önce',
            'today' => 'Bugün',
            'no_data' => 'Veri yok',
            'details' => 'Günlük Ayrıntılar',
            'columns' => [
                'day' => 'Gün',
                'status' => 'Durum',
                'downtime' => 'Kesinti',
            ],
            'minutes' => ':count dk',
            'clear' => 'Son :days günde kesinti kaydedilmedi.',
        ],
        'incidents' => [
            'active' => [
                'title' => 'Süren Olaylar',
                'none' => 'Şu anda süren bir olay yok.',
            ],
            'recent' => [
                'title' => 'Geçmiş Olaylar',
                'none' => 'Son :days günde çözülen bir olay yok.',
            ],
            'started' => 'Başlangıç',
            'resolved' => 'Çözüm',
            'impact' => 'Etki',
            'updates' => 'Güncellemeler',
            'no_updates' => 'Bu olay için henüz bir güncelleme yayımlanmadı.',
            'back' => 'Durum Sayfasına Dön',
        ],
        'maintenance' => [
            'title' => 'Bakım Duyuruları',
            'active' => 'Süren Bakım',
            'upcoming' => 'Yaklaşan Bakım',
        ],
        'subscribe' => [
            'title' => 'Güncellemelere Abone Olun',
            'description' => 'Olay ve bakım duyurularını e-postayla alın. Abonelik, e-postadaki onay bağlantısıyla başlar.',
            'email' => 'E-posta Adresi',
            'submit' => 'Abone Ol',
            'trap' => 'Bu alanı boş bırakın',
            'feeds' => 'Beslemeler',
        ],
        'subscription' => [
            'received' => [
                'title' => 'E-postanızı Kontrol Edin',
                'description' => 'Adres geçerliyse bir onay bağlantısı gönderdik. Abonelik, bağlantıya tıkladığınızda başlar.',
            ],
            'confirm' => [
                'title' => 'Aboneliği Onaylayın',
                'description' => 'Durum bildirimlerini almak için aşağıdaki düğmeyi kullanın.',
            ],
            'confirmed' => [
                'title' => 'Abonelik Onaylandı',
                'description' => 'Olay ve bakım duyurularını bu adrese göndereceğiz.',
            ],
            'unavailable' => [
                'title' => 'Onay Tamamlanamadı',
                'description' => 'Bu abonelik onaylanamıyor; zaten iptal edilmiş olabilir. Durum sayfasından yeniden abone olabilirsiniz.',
            ],
            'unsubscribe' => [
                'title' => 'Abonelikten Çıkın',
                'description' => 'Bu adrese durum bildirimi gönderilmesini durdurmak için aşağıdaki düğmeyi kullanın.',
            ],
            'unsubscribed' => [
                'title' => 'Abonelikten Çıktınız',
                'description' => 'Bu adrese artık durum bildirimi göndermeyeceğiz. Fikrinizi değiştirirseniz durum sayfasından yeniden abone olabilirsiniz.',
            ],
            'error' => [
                'title' => 'Abonelik Kaydedilemedi',
                'description' => 'Geçerli bir e-posta adresi yazıp yeniden deneyin.',
            ],
            'back' => 'Durum Sayfasına Dön',
        ],
    ],
];
