<?php

/*
| Konsol komutlarının (kurtarma, rol, saklama süresi ve panel adresi) çıktı metinleri.
*/

return [
    'account_missing' => 'Bu e-postayla kayıtlı hesap yok.',
    'owner_granted' => 'Hesap etkin Sahip yapıldı; ilk girişte MFA kurulumu istenecek.',
    'mfa_reset' => 'MFA sıfırlandı; hesap bir sonraki girişte yeniden kurmalıdır.',
    'roles_owner_exists' => 'Sahip rolünde kullanıcı zaten var; değişiklik yapılmadı.',
    'roles_no_active' => 'Etkin kullanıcı yok; Sahip atanamadı. Yönetici hesabını `db:seed --class=AdminUserSeeder` ile oluşturun.',
    'roles_migrated' => ':count hesaba rol atandı.',
    'activity_pruned' => ':count etkinlik kaydı silindi.',
    'activity_retention_too_short' => 'Saklama süresi çok kısa (en az :default gün, güvenlik günlüklerinde en az :security gün); hiçbir kayıt silinmedi.',
    'login_attempts_pruned' => ':count giriş denemesi kaydı silindi.',
    'login_attempts_retention_too_short' => 'Saklama süresi çok kısa (en az :days gün); hiçbir kayıt silinmedi.',
    'panel_reset_unsaved' => 'Veritabanındaki ayar yazılamadı; yalnız ayna sıfırlandı. Veritabanı dönünce komutu yineleyin.',
    'panel_changed' => 'Rota önbelleği kullanıyorsanız `php artisan route:cache` çalıştırın; Nginx giriş sınırı satırını yeni adrese göre güncelleyin.',
    'panel_address' => 'Panel adresi: :url',
    'panel_login' => 'Giriş ekranı: :url',
    'panel_out_of_sync' => 'Veritabanındaki ayar farklı ya da okunamıyor (:stored). `panel:path --sync` ile eşitleyin.',

    'design' => [
        'adoption_directory' => ':directory (:files görünüm)',
        'adoption_row' => 'bileşen :components · ham etiket :raw · satır içi stil :styles',
        'adoption_total' => 'Ham etiket ve satır içi stil toplamı: :count (hedef 0; kalanlar test istisna tablosundadır).',
        'tokens_extension' => 'Dosya adı .tokens.json ile bitmelidir.',
        'tokens_written' => 'Token’lar yazıldı: :path',
    ],
    'lang_add' => [
        'invalid_code' => 'Dil kodu 2-3 küçük harften oluşmalıdır (örn. es).',
        'exists' => ':code dili zaten mevcut.',
        'invalid_name' => 'Dil adı boş olamaz; tırnak ve ters eğik çizgi içeremez.',
        'invalid_region' => 'Bölge kodu 2 büyük harften oluşmalıdır (örn. ES).',
        'created' => 'lang/:code iskeleti oluşturuldu.',
        'config_malformed' => 'config/locales.php beklenen biçimde değil; dil kaydı yazılmadı.',
        'config_manual' => 'config/locales.php dosyasındaki “supported” listesine elle ekleyin: :entry',
        'registered' => ':entry (:region) config/locales.php dosyasına eklendi.',
        'config_hint' => 'config/locales.php dosyasındaki “supported” listesine ekleyin: :entry',
        'fill_hint' => 'Değerleri doldurmak için Sistem > Çeviri Yönetimi sayfasını kullanın.',
    ],
    'lang_check' => [
        'consistent' => 'Dil dosyaları tutarlı.',
        'issues_found' => ':count sorun bulundu.',
        'columns' => ['Tür', 'Dil', 'Dosya', 'Anahtar', 'Ayrıntı'],
    ],
    'permissions' => [
        'consistent' => 'Yetki kataloğu tutarlı.',
        'no_policy' => 'Resource politikasız: :resource',
        'ungated_page' => 'İzin kapısı olmayan sayfa: :class',
        'ungated_widget' => 'İzin kapısı olmayan bileşen: :class',
        'malformed' => 'Biçimi bozuk izin: :value',
        'duplicate' => 'Yinelenen izin değeri var.',
        'not_owner' => 'Sahip’te bulunmayan izin: :value',
        'dead' => 'Ölü izin (hiçbir yerde uygulanmıyor): :value',
    ],
];
