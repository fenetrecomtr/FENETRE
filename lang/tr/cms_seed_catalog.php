<?php

/*
| Katalog tohum metinleri (plan özetleri) ve tohum yenileme komutunun (`site:seed-refresh`) çıktı metinleri.
*/

return [
    'plans' => [
        'starter' => 'Satış, stok ve finansın temellerini tek yerde toplamak isteyen küçük ekipler için.',
        'business' => 'Muhasebe ve proje yönetimiyle büyüyen işletmeler için.',
        'enterprise' => 'İnsan kaynakları ve otomasyon dahil geniş kapsam isteyen kuruluşlar için.',
    ],
    'matrix' => ['group' => 'Modüller'],
    'refresh' => [
        'description' => 'Eski tohum görsellerini ve dokunulmamış tohum sayfalarını yeniler (varsayılan: deneme çalıştırması)',
        'nothing' => 'Yenilenecek eski tohum içeriği yok.',
        'dry_run' => ':count değişiklik planlandı. Uygulamak için --apply ekleyin.',
        'applied' => ':count değişiklik uygulandı.',
        'kind' => 'Tür',
        'target' => 'Hedef',
        'art' => 'Görsel',
        'page' => 'Sayfa',
        'plan' => 'Plan Özeti',
        'legal' => 'Yasal Sayfa',
        'pricing' => 'Fiyat Metni',
        'matrix' => 'Karşılaştırma Satırı',
        'link' => 'Eski Bağlantı',
    ],
];
