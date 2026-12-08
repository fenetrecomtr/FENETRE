<?php

/*
| Genel site katalog görünümleri (fiyat sayfası, karşılaştırma, modül dizini, plan/modül profilleri): arayüz metinleri.
| Plan, modül ve özellik adları katalogdan gelir; burada yalnız bileşen etiketleri, dönem ekleri ve varsayılan başlıklar bulunur.
*/

return [
    /* Fiyat seçicisi (para birimi ve dönem; JavaScript'siz GET formu). */
    'controls' => [
        'label' => 'Fiyat Seçenekleri',
        'currency' => 'Para Birimi',
        'period' => 'Dönem',
        'apply' => 'Uygula',
    ],

    /* Fiyat metinleri: dönem eki ve fiyatı olmayan plan için yönlendirme. */
    'price' => [
        'per' => [
            'monthly' => '/ ay',
            'yearly' => '/ yıl',
        ],
        'on_request' => 'Teklif Alın',
    ],

    /* Panelde fiyat dipnotu girilmediğinde gösterilen vergi notu (fiyatlar KDV hariç gösterilir). */
    'tax_note' => 'Fiyatlara KDV dahil değildir; vergi ödeme adımında eklenir.',

    /* Yıllık ödemenin saklı fiyatlardan türetilen değeri: fiyatın altında ve dönem seçeneğinde. */
    'annual' => [
        'selected' => 'Aylık karşılığı :monthly · yılda :saving tasarruf',
        'offer' => 'Yıllık ödemede aylık :monthly · yılda :saving tasarruf',
        'option' => ':period (tasarruf en çok %:percent)',
    ],

    'plan' => [
        'buy' => 'Satın Al',
        'contact' => 'İletişime Geçin',
        'details' => 'Ayrıntılar',
        'includes' => 'Dahil Modüller',
        'trial' => ':days gün ücretsiz deneme',
        'more_modules' => '+:count modül daha',
        'core_label' => 'Her Lisansta Dahil',
        /* Her lisansa dahil çekirdek (modül değildir, ayrıca satılmaz). */
        'core' => [
            'sales' => 'Müşteri, sipariş ve fatura yönetimi',
            'stock' => 'Stok, katalog ve temel finans',
            'support' => 'Destek talepleri ve iletişim',
            'users' => 'Kullanıcılar, roller ve ayarlar',
        ],
    ],

    /* Bloklarda başlık girilmediğinde kullanılan varsayılan başlıklar. */
    'plan_cards' => ['title' => 'Planlar'],
    'pricing_table' => ['title' => 'Planlar ve Fiyatlar'],
    'compare' => [
        'title' => 'Planları Karşılaştırın',
        'empty_title' => 'Karşılaştırma Verisi Henüz Eklenmedi',
        'empty_text' => 'Planlar için özellik karşılaştırması hazırlandığında bu sayfada görünecek. Planların güncel fiyatlarına fiyatlandırma sayfasından ulaşabilirsiniz.',
        'empty_pricing' => 'Fiyatlandırmayı Gör',
    ],
    'module_grid' => [
        'title' => 'Modüller',
        'intro' => 'Ek modüllerin her biri çekirdeğin üzerine ayrı olarak lisanslanır. İhtiyacınız olanları seçin; modülün ayrıntıları kendi sayfasındadır.',
        'cta_title' => 'Hangi Modüllerin Gerektiğinden Emin Değil misiniz?',
        'cta_text' => 'Süreçlerinizi anlatın; size uyan kapsamı birlikte belirleyelim.',
        'cta_button' => 'Bize Ulaşın',
    ],

    'module' => [
        'contact_only' => 'Teklif Üzerine',
        'addon' => 'Ek Modül',
        'contact' => 'İletişime Geçin',
        'see_plans' => 'Planları Görün',
        'included_in' => 'Dahil Olduğu Planlar',
        'status' => [
            'priced' => 'Ek modül olarak satın alınabilir',
            'addon' => 'Ek modül olarak sunulur',
            'contact' => 'Yalnız teklif üzerine verilir',
        ],
    ],

    'subject' => [
        'plan' => 'Plan',
        'module' => 'Modül',
    ],

    'hub' => [
        'features_title' => 'Özellikler',
        'features_intro' => 'Ürünün her alanını ayrıntılı anlatan sayfalar.',
    ],

    'profile' => [
        'features' => 'Öne Çıkan Özellikler',
        'summary_label' => 'Fiyat Özeti',
    ],
];
