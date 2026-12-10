<?php

/*
| İçerik paneli: menüler, karşılaştırma özellikleri ve plan/modül sayfaları (katalog profilleri) etiketleri.
*/

return [
    'menus' => [
        'model' => 'Menü',
        'plural' => 'Menüler',
        'items' => 'Menü Öğeleri',
        'location' => 'Konum',
        'type' => 'Hedef Türü',
        'target' => 'Hedef',
        'route_name' => 'Rota Adı',
        'url' => 'Adres',
        'parent' => 'Üst Öğe',
        'parent_hint' => 'Boş bırakırsanız öğe üst düzeyde yer alır; en çok iki seviye kullanılabilir.',
        'label' => 'Etiket',
        'description' => 'Açıklama',
        'icon' => 'Simge',
        'icon_hint' => 'Örnek: heroicon-o-bolt. Boş bırakılabilir.',
        'image' => 'Görsel',
        'image_hint' => 'Öne çıkan kart görseli. Yalnız alt öğelerde kullanılır: görselli öğe geniş menüde başlık, açıklama ve görselle kart olarak çıkar. Boş bırakılabilir.',
        'is_cta' => 'Vurgulu Düğme',
        'new_tab' => 'Yeni Sekmede Aç',
    ],
    'features' => [
        'model' => 'Özellik Grubu',
        'plural' => 'Karşılaştırma Özellikleri',
        'rows' => 'Özellik Satırları',
        'row_label' => 'Özellik Adı',
        'hint' => 'İpucu',
        'module' => 'Bağlı Modül',
        'module_hint' => 'Modül seçilirse hücreler plan-modül ilişkisinden otomatik gelir; elle değer girilmez.',
        'cells' => 'Plan Değerleri',
        'plan' => 'Plan',
        'value' => 'Değer',
        'value_text' => 'Metin',
    ],
    'profiles' => [
        'model' => 'Katalog Profili',
        'plural' => 'Plan ve Modül Sayfaları',
        'headline' => 'Başlık',
        'tagline' => 'Slogan',
        'features' => 'Özellikler',
        'feature_title' => 'Özellik Başlığı',
        'feature_text' => 'Özellik Metni',
        'subject' => 'Bağlı Kayıt',
        'subject_type' => 'Tür',
        'subject_name' => 'Plan veya Modül',
        'subjects' => [
            'plan' => 'Plan',
            'module' => 'Modül',
        ],
    ],
];
