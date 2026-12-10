<?php

/*
| Medya klasör haritası etiketleri, tohum görsellerinin alternatif metinleri ve `site:media-relayout` çıktısı.
| Klasör haritasının kendisi `App\Support\Media\MediaFolders` sınıfındadır.
*/

return [
    'folders' => [
        'genel' => 'Genel',
        'marka' => 'Marka',
        'ikon' => 'İkonlar',
        'kurumsal' => 'Kurumsal',
        'hizmetler' => 'Hizmetler',
        'erp-crm' => 'ERP ve CRM',
        'referanslar' => 'Referanslar',
        'projeler' => 'Projeler',
        'blog' => 'Blog',
        'belgeler' => 'Belgeler',
    ],

    'command' => [
        'nothing' => 'Taşınacak medya yok; tüm kayıtlar klasör düzeninde.',
        'collection' => 'Koleksiyon',
        'from' => 'Şu Anki Yol',
        'to' => 'Yeni Yol',
        'meaningless' => ':count dosyanın adı yalnızca sayıdan oluşuyor; anlamlı bir adla yeniden yüklenmeli.',
        'dry_run' => ':count kayıt taşınacak. Uygulamak için komutu --apply ile çalıştırın.',
        'applied' => ':count kayıt taşındı.',
    ],

    'alt' => [
        'logo' => 'Marka logosu yüklenene kadar gösterilen yer tutucu logo simgesi',
        'share' => 'Logo simgesi ve yer tutucu metin çizgileri olan varsayılan paylaşım görseli',
        'app_icon' => 'Düz zemin üzerinde logo simgesi olan uygulama ikonu kaynağı',
        'company' => 'Ekip üyesi kartları ve şirket rakamlarından oluşan şematik çizim',
        'setup' => 'Sunucu birimleri ve tamamlanmış kurulum denetiminden oluşan şematik çizim',
        'migration' => 'Bir tablonun sistem kayıt listesine taşınmasını gösteren şematik çizim',
        'training' => 'Adımlar ve katılımcılardan oluşan eğitim tahtasının şematik çizimi',
        'support' => 'Destek yazışması ve talep kartından oluşan şematik çizim',
        'reference_retail' => 'Perakende işletmesi için alıntı ve üç ana rakam içeren referans kartının şematik çizimi',
        'reference_manufacturing' => 'Üretim işletmesi için alıntı ve üç ana rakam içeren referans kartının şematik çizimi',
        'reference_services' => 'Hizmet işletmesi için alıntı ve üç ana rakam içeren referans kartının şematik çizimi',
        'project_rollout' => 'Aşamalı çubuklardan oluşan proje zaman çizelgesinin şematik çizimi',
        'project_data_migration' => 'İlerleme halkası ve aktarım aşamalarından oluşan şematik çizim',
        'project_integration' => 'Altı sisteme bağlı merkezi bir sistemin şematik çizimi',
    ],
];
