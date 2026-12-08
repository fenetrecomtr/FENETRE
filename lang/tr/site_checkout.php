<?php

/*
| Ödeme akışı sayfaları: ödeme formu, ödeme bağlantısı ve sonuç sayfaları metinleri (genel, oturumsuz yüzey).
| Alan etiketleri, doğrulama adları ve hata iletileri `billing_checkout.php` içindedir.
| Başlıklar, düğmeler ve etiketler her sözcük büyük harfle; cümleler normal yazım kuralıyla yazılır.
*/

return [
    'page' => [
        'checkout' => [
            'title' => 'Ödeme',
            'description' => 'Planınızı seçin, fatura bilgilerinizi girin ve siparişinizi güvenli ödeme sayfasında tamamlayın.',
        ],
        'pay' => [
            'title' => 'Siparişinizi Ödeyin',
            'description' => 'Sipariş özetinizi kontrol edin ve güvenli ödeme sayfasına geçin.',
        ],
    ],

    'sections' => [
        'plan' => 'Plan ve Dönem',
        'plan_description' => 'Satın almak istediğiniz planı, dönemi ve para birimini seçin.',
        'invoice' => 'Fatura Bilgileri',
        'invoice_description' => 'Faturanız bu bilgilerle kesilir; ödeme bağlantısı ve lisans bilgileri e-posta adresinize gönderilir.',
        'coupon' => 'İndirim Kuponu',
        'summary' => 'Sipariş Özeti',
        'order' => 'Sipariş Bilgileri',
    ],

    'fields' => [
        'modules' => 'Ek Modüller',
        'invoice_type' => 'Fatura Tipi',
    ],

    'kinds' => [
        'individual' => 'Bireysel',
        'corporate' => 'Kurumsal',
    ],

    'help' => [
        'text' => 'Yardıma mı ihtiyacınız var? Bize yazın:',
        'email' => 'Fatura ve ödeme bağlantısı bu adrese gönderilir.',
        'tax_id' => 'Vergi numaranız faturaya yazılır. AB’deki şirketlerde KDV numarası doğrulanır.',
    ],

    'actions' => [
        'new_order' => 'Yeni Sipariş Oluştur',
        'update_summary' => 'Özeti Güncelle',
        'apply_coupon' => 'Kuponu Uygula',
        'continue_payment' => 'Ödemeye Geç',
        'pay' => 'Şimdi Öde',
        'retry' => 'Ödemeyi Tekrar Dene',
        'open_portal' => 'Müşteri Alanına Git',
        'download_invoice' => 'Faturayı İndir',
    ],

    'consent' => [
        'label' => ':terms ve :privacy metinlerini okudum ve kabul ediyorum.',
        'terms' => 'Satış Koşulları',
        'privacy' => 'Gizlilik Politikası',
        'plain' => 'Satış koşullarını ve gizlilik politikasını okudum ve kabul ediyorum.',
    ],

    'security' => [
        'closed' => 'Güvenlik doğrulaması şu anda yapılamadığı için ödeme formu kapalı. Lütfen daha sonra tekrar deneyin.',
        'captcha_noscript' => 'Güvenlik doğrulaması için JavaScript’i etkinleştirmeniz gerekir.',
        'trap' => 'Bu alanı boş bırakın',
    ],

    'errors' => [
        'summary_title' => 'Formda düzeltmeniz gereken alanlar var.',
    ],

    'empty' => [
        'title' => 'Satın Alınabilir Plan Yok',
        'description' => 'Lütfen daha sonra tekrar deneyin ya da bizimle iletişime geçin.',
        'pricing' => 'Fiyatları İncele',
        'contact' => 'Bize Ulaşın',
    ],

    'summary' => [
        'subtotal' => 'Ara Toplam',
        'discount' => 'İndirim',
        'discount_coupon' => 'İndirim (:code)',
        'tax' => 'KDV (%:rate)',
        'total' => 'Toplam',
        'coupon_applied' => 'Kupon uygulandı: :code',
        'empty' => 'Özeti görmek için bir plan, dönem ve para birimi seçin.',
        'secure_note' => 'Ödeme, sağlayıcının güvenli sayfasında alınır; kart bilgileriniz bizde saklanmaz.',
        'stale' => 'Özet güncellenemedi. Aşağıdaki tutarlar güncel olmayabilir; ödemeye geçmeden önce özeti yeniden güncelleyin.',
        'not_current' => 'Güncel Değil',
    ],

    'order' => [
        'number' => 'Sipariş No',
        'date' => 'Sipariş Tarihi',
        'buyer' => 'Alıcı',
        'email' => 'E-posta',
    ],

    'pay' => [
        'valid_until' => 'Bu bağlantı :date tarihine kadar geçerlidir.',
        'reasons' => [
            'paid' => 'Bu siparişin ödemesi alındı.',
            'cancelled' => 'Bu sipariş iptal edildi; ödeme yapılamaz.',
            'expired' => 'Bu siparişin süresi dolmuş. Yeni bir sipariş oluşturabilirsiniz.',
        ],
    ],

    'result' => [
        'refreshing' => 'Sonuç bekleniyor. Bu sayfa birkaç saniyede bir kendini yeniler.',
        'delayed' => 'Sonuç beklenenden uzun sürüyor. Durumu e-posta ile bildireceğiz; bu sayfayı kapatabilirsiniz.',
        'success' => [
            'title' => 'Ödemeniz Alındı',
            'badge' => 'Başarılı',
            'description' => 'Siparişiniz tamamlandı. Fatura ve lisans bilgileriniz aşağıda ve e-posta adresinizde.',
        ],
        'activating' => [
            'title' => 'Hesabınız Hazırlanıyor',
            'badge' => 'İşleniyor',
            'description' => 'Ödemeniz alındı. Lisansınız ve faturanız birkaç saniye içinde hazır olacak.',
        ],
        'processing' => [
            'title' => 'Ödeme Doğrulanıyor',
            'badge' => 'Bekleniyor',
            'description' => 'Ödeme sağlayıcınız işlemi onaylıyor. Lütfen bu sayfayı kapatmayın.',
        ],
        'failed' => [
            'title' => 'Ödeme Tamamlanamadı',
            'badge' => 'Başarısız',
            'description' => 'Ödeme alınamadı. Aynı siparişle yeniden deneyebilir ya da başka bir ödeme yöntemi kullanabilirsiniz.',
        ],
        'incomplete' => [
            'title' => 'Ödeme Tamamlanmadı',
            'badge' => 'Tamamlanmadı',
            'description' => 'Ödeme işlemi bitmeden sayfadan ayrıldınız. Siparişiniz korundu; aynı siparişle ödemeyi yeniden deneyebilirsiniz.',
        ],
        'abandoned' => [
            'title' => 'Ödemeden Vazgeçildi',
            'badge' => 'Vazgeçildi',
            'description' => 'Ödeme yapılmadı. Siparişiniz korundu; hazır olduğunuzda ödemeyi sürdürebilirsiniz.',
        ],
        'expired' => [
            'title' => 'Siparişin Süresi Doldu',
            'badge' => 'Süresi Doldu',
            'description' => 'Bu sipariş için ödeme süresi geçti. Yeni bir sipariş oluşturarak devam edebilirsiniz.',
        ],
        'cancelled' => [
            'title' => 'Sipariş İptal Edildi',
            'badge' => 'İptal Edildi',
            'description' => 'Bu sipariş iptal edildi. Dilerseniz yeni bir sipariş oluşturabilirsiniz.',
        ],
        'review' => [
            'title' => 'Ödemeniz İnceleniyor',
            'badge' => 'İnceleniyor',
            'description' => 'Ekibimiz ödemenizi doğrulamak için kaydı inceliyor. Sonucu e-posta ile bildireceğiz.',
        ],
    ],

    'next' => [
        'title' => 'Sonraki Adımlar',
        'license_key' => 'Lisans Anahtarı',
        'license_key_note' => 'Bu anahtar yalnızca bir kez gösterilir. Lütfen şimdi güvenli bir yere kaydedin.',
        'license_emailed' => 'Lisans anahtarınız :email adresine gönderildi.',
        'invoice' => 'Faturanız :number numarasıyla kesildi.',
        'invoice_pending' => 'Faturanız hazırlanıyor ve :email adresine gönderilecek.',
        'portal' => 'Faturalarınızı, aboneliğinizi ve lisanslarınızı Müşteri Alanı’ndan yönetebilirsiniz.',
    ],

    'link_invalid' => [
        'title' => 'Bağlantı Geçersiz',
        'description' => 'Bu ödeme bağlantısı geçersiz ya da süresi dolmuş.',
        'empty_title' => 'Bağlantı Açılamıyor',
        'empty_description' => 'Güvenliğiniz için ödeme bağlantılarının süresi sınırlıdır. Yeni bir sipariş oluşturabilir veya bize ulaşabilirsiniz.',
    ],
];
