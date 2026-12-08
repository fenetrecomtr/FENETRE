<?php

/*
| Ödeme sayfaları ve müşteri faturalama portalı metinleri (genel, oturumsuz yüzey).
| Başlıklar, düğmeler ve tablo başlıkları her sözcük büyük harfle; cümleler normal yazım kuralıyla yazılır.
*/

return [
    'fields' => [
        'plan' => 'Plan',
        'period' => 'Dönem',
        'currency' => 'Para Birimi',
        'coupon' => 'Kupon Kodu',
        'country' => 'Ülke',
        'name' => 'Ad veya Unvan',
        'email' => 'E-posta',
        'tax_id' => 'Vergi Numarası',
        'tax_office' => 'Vergi Dairesi',
        'city' => 'Şehir',
        'postal_code' => 'Posta Kodu',
        'address' => 'Adres',
        'accept_terms' => 'Koşullar',
    ],

    'errors' => [
        'rate_limited' => 'Kısa sürede çok fazla deneme yapıldı. Lütfen biraz bekleyip tekrar deneyin.',
        'too_many_failures' => 'Art arda başarısız ödeme denemesi yapıldı. Güvenliğiniz için bir süre sonra tekrar deneyin.',
        'currency_unavailable' => 'Seçtiğiniz para biriminde ödeme şu anda alınamıyor.',
        'gateway_unavailable' => 'Ödeme sağlayıcısına şu anda ulaşılamıyor. Siparişiniz korundu; lütfen birkaç dakika sonra tekrar deneyin.',
        'already_paid' => 'Bu siparişin ödemesi zaten alınmış.',
        'order_not_payable' => 'Bu sipariş için ödeme yapılamaz.',
        'order_expired' => 'Bu siparişin süresi dolmuş. Lütfen yeni bir sipariş oluşturun.',
        'busy' => 'Siparişiniz işleniyor. Lütfen sayfayı kapatmadan birkaç saniye bekleyin.',
        'price_unavailable' => 'Seçtiğiniz plan bu para birimi ve dönemde satılmıyor.',
        'price_changed' => 'Fiyat güncellendi. Lütfen yeni özeti kontrol edip siparişi yeniden onaylayın.',
        'tax_id_invalid' => 'Girdiğiniz vergi numarası geçerli değil.',
        'verification_failed' => 'Güvenlik doğrulaması tamamlanamadı. Lütfen formu yeniden gönderin.',
        'plan_unavailable' => 'Seçilen plan satın alınamıyor.',
    ],

    'access' => [
        'conflict' => 'Bu e-posta adresi zaten kayıtlı. Adres size aitse gönderdiğimiz bağlantıyla parolanızı belirleyip giriş yapın.',
    ],

    'mail' => [
        'profile_changed_subject' => 'Fatura bilgileriniz değiştirildi',
        'profile_changed_title' => 'Fatura bilgileri değiştirildi',
        'profile_changed_intro' => ':brand fatura hesabınızdaki fatura e-postası veya vergi numarası az önce değiştirildi.',
        'profile_changed_notice' => 'Değişikliği siz yaptıysanız bu e-postayı yok sayabilirsiniz. Siz yapmadıysanız hesabınızı güvene almamız için hemen bizimle iletişime geçin.',
    ],

    'portal' => [
        'cancel' => 'Aboneliği İptal Et',
        'cancel_note' => 'Ayrılma nedeniniz (isteğe bağlı)',
        'print' => 'Yazdır / PDF Olarak Kaydet',
        'flash' => [
            'cancelled' => 'Aboneliğiniz dönem sonunda iptal edilecek.',
            'resumed' => 'İptal geri alındı; aboneliğiniz yenilenmeye devam edecek.',
            'plan_scheduled' => 'Plan değişikliği mevcut dönemin sonunda uygulanacak.',
            'method_submitted' => 'Ödeme yöntemi bilgileriniz gönderildi. Sağlayıcı onayladığında listede görünecek.',
            'profile_saved' => 'Fatura bilgileriniz güncellendi.',
        ],
        'errors' => [
            'cannot_resume' => 'Bu abonelik için iptal geri alınamaz.',
            'plan_unavailable' => 'Seçilen plana geçiş yapılamıyor.',
        ],
    ],

];
