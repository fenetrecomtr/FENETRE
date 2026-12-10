<?php

return [

    'commands' => [
        'renewed' => 'Yenileme tamamlandı: :invoiced fatura kesildi, :charged çekim başlatıldı, :past_due abonelik gecikmeye alındı, :ended abonelik sonlandı, :trials deneme sona erdi.',
        'dunning' => 'Tahsilat takibi tamamlandı: :retried yeniden deneme, :notices son uyarı, :suspended askıya alma, :cancelled iptal.',
        'reminders' => ':count hatırlatma gönderildi.',
        'reconciled' => 'Uzlaştırma tamamlandı: :synced ödeme sağlayıcıdan sorgulandı, :fulfilled sipariş yeniden karşılanmaya gönderildi, :refunds bekleyen iade yeniden iletildi.',
        'ledger_reconciled' => 'Defter uzlaştırması tamamlandı: :checked müşteri/para birimi çifti kontrol edildi, :drifted çiftte sapma bulundu.',
        'pruned' => ':count ödeme olayının yükü boşaltıldı.',
        'invoice_pdfs' => ':generated fatura PDF’i üretildi, :failed üretilemedi.',
    ],

    'checkout' => [
        /* Ödeme sayfasında kalem adı bulunamadığında gösterilen satır adı. */
        'fallback_item' => 'Sipariş',
    ],

    'config' => [
        'ok' => 'Ödeme yapılandırması geçerli.',
        'unavailable' => '“:gateway” ödeme sürücüsü bu ortamda kullanılamaz.',
        'missing' => '“:gateway” için gerekli ayar eksik: :key',
        'turnstile_missing' => 'Bot koruması (Turnstile) zorunlu ancak site veya gizli anahtarı yapılandırılmamış; ödeme formu kapalı kalır.',
        'legal_missing' => ':locale dilinde :document bağlantısı yok: sayfayı panelden yayımlayın ya da ortam adresini tanımlayın.',
        'documents' => [
            'terms' => 'Koşullar',
            'privacy' => 'Gizlilik',
        ],
        'redirect_origin_missing' => '“:gateway” ödeme sayfasının yönlendirme kökeni türetilemiyor; güvenlik politikası ödemeyi engeller. Yönlendirme kökeni ayarını tanımlayın.',
    ],

];
