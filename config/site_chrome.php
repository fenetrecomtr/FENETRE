<?php

/*
|--------------------------------------------------------------------------
| Genel site sayfa kabuğu (üst bar, alt bilgi, alt sekme çubuğu, bantlar)
|--------------------------------------------------------------------------
| İçerik (menüler, duyuru, çağrı düğmesi, telif, sosyal bağlantılar) panelden gelir; burada yalnız tarayıcı tarafı
| tercihlerin saklandığı çerez adları ve çubuk sınırı bulunur. Çerez adları marka içermez; JS yazar, sunucu okumaz,
| bu yüzden sayfa önbelleği çerezden etkilenmez.
*/

return [

    /* Dil değiştiricide seçilen dilin saklandığı çerez (ana dil kökünde dil önerisi bandını besler). */
    'language_cookie' => 'site_locale',

    /* Onay bandında verilen kararın (`granted` / `denied`) saklandığı çerez. */
    'consent_cookie' => 'site_consent',

    /* Alt sekme çubuğundaki en çok hücre sayısı ("Daha Fazla" hücresi dahil; tasarım sistemi üst sınırı 5'tir). */
    'tab_bar_cells' => 5,

    /* Sosyal ağların görünen adları (ayar anahtarı => ad); listede olmayan anahtar başlık biçiminde yazılır. */
    'social_networks' => [
        'bluesky' => 'Bluesky',
        'facebook' => 'Facebook',
        'github' => 'GitHub',
        'gitlab' => 'GitLab',
        'instagram' => 'Instagram',
        'linkedin' => 'LinkedIn',
        'mastodon' => 'Mastodon',
        'pinterest' => 'Pinterest',
        'tiktok' => 'TikTok',
        'whatsapp' => 'WhatsApp',
        'x' => 'X',
        'xing' => 'XING',
        'youtube' => 'YouTube',
    ],

    /* Çözülmüş menülerin önbellekte tutulma süresi (sn); anahtar `SeoEpoch` içerdiği için süre yalnız depo temizliğidir. */
    'menu_cache_ttl' => 86400,
];
