<?php

/*
|--------------------------------------------------------------------------
| Hesap ekranları (giriş, kayıt, parola, doğrulama)
|--------------------------------------------------------------------------
| Adres parçaları dile özeldir ve sitenin URL şemasını izler: ana dil öneksiz (`/giris/`), diğer diller önekli
| (`/en/login/`). Her parça kendiliğinden ayrılmış yol parçasıdır (`PanelPath::sharedSegments()`: içerik sayfasına verilemez,
| hizmet işçisi saklamaz).
*/

return [

    // Ekran => dil => adres parçası.
    'slugs' => [
        'login' => ['tr' => 'giris', 'en' => 'login', 'de' => 'anmelden', 'fr' => 'connexion', 'nl' => 'inloggen'],
        'register' => ['tr' => 'kayit-ol', 'en' => 'register', 'de' => 'registrieren', 'fr' => 'inscription', 'nl' => 'registreren'],
        'forgot' => ['tr' => 'sifremi-unuttum', 'en' => 'forgot-password', 'de' => 'passwort-vergessen', 'fr' => 'mot-de-passe-oublie', 'nl' => 'wachtwoord-vergeten'],
        'reset' => ['tr' => 'sifre-sifirla', 'en' => 'reset-password', 'de' => 'passwort-zuruecksetzen', 'fr' => 'reinitialiser-mot-de-passe', 'nl' => 'wachtwoord-herstellen'],
        'verify' => ['tr' => 'e-posta-dogrula', 'en' => 'verify-email', 'de' => 'e-mail-bestaetigen', 'fr' => 'verifier-email', 'nl' => 'e-mail-bevestigen'],
        'two-factor' => ['tr' => 'iki-adimli-dogrulama', 'en' => 'two-factor', 'de' => 'zwei-faktor', 'fr' => 'double-authentification', 'nl' => 'tweestapsverificatie'],
        'logout' => ['tr' => 'cikis', 'en' => 'logout', 'de' => 'abmelden', 'fr' => 'deconnexion', 'nl' => 'uitloggen'],
        // Müşteri alanının kökü (`/hesabim/`); alt sayfaları `area_pages` altındadır.
        'area' => ['tr' => 'hesabim', 'en' => 'account', 'de' => 'konto', 'fr' => 'compte', 'nl' => 'account'],
    ],

    // Müşteri alanı sayfası => dil => kökten sonraki adres parçası (`/hesabim/faturalar/`). Abonelik işlemleri
    // (`plan`, `cancel`, `resume`, `payment-method`, `return`) abonelik parçasının altındadır; `download` imzalı belge ucudur.
    'area_pages' => [
        'licenses' => ['tr' => 'lisanslar', 'en' => 'licenses', 'de' => 'lizenzen', 'fr' => 'licences', 'nl' => 'licenties'],
        'subscription' => ['tr' => 'abonelik', 'en' => 'subscription', 'de' => 'abonnement', 'fr' => 'abonnement', 'nl' => 'abonnement'],
        'invoices' => ['tr' => 'faturalar', 'en' => 'invoices', 'de' => 'rechnungen', 'fr' => 'factures', 'nl' => 'facturen'],
        'history' => ['tr' => 'gecmis', 'en' => 'history', 'de' => 'verlauf', 'fr' => 'historique', 'nl' => 'geschiedenis'],
        'profile' => ['tr' => 'profil', 'en' => 'profile', 'de' => 'profil', 'fr' => 'profil', 'nl' => 'profiel'],
        'plan' => ['tr' => 'plan', 'en' => 'plan', 'de' => 'tarif', 'fr' => 'formule', 'nl' => 'pakket'],
        'cancel' => ['tr' => 'iptal', 'en' => 'cancel', 'de' => 'kuendigen', 'fr' => 'resilier', 'nl' => 'opzeggen'],
        'resume' => ['tr' => 'devam-et', 'en' => 'resume', 'de' => 'fortsetzen', 'fr' => 'reprendre', 'nl' => 'hervatten'],
        'payment-method' => ['tr' => 'odeme-yontemi', 'en' => 'payment-method', 'de' => 'zahlungsmethode', 'fr' => 'moyen-de-paiement', 'nl' => 'betaalmethode'],
        'return' => ['tr' => 'donus', 'en' => 'return', 'de' => 'rueckkehr', 'fr' => 'retour', 'nl' => 'terugkeer'],
        'download' => ['tr' => 'indir', 'en' => 'download', 'de' => 'herunterladen', 'fr' => 'telecharger', 'nl' => 'downloaden'],
        // Destek sekmesi: liste (`support`), yeni talep, yanıt, çözüldü işareti ve ek dosyası.
        'support' => ['tr' => 'destek', 'en' => 'support', 'de' => 'support', 'fr' => 'assistance', 'nl' => 'ondersteuning'],
        'support-new' => ['tr' => 'yeni', 'en' => 'new', 'de' => 'neu', 'fr' => 'nouveau', 'nl' => 'nieuw'],
        'support-reply' => ['tr' => 'yanit', 'en' => 'reply', 'de' => 'antwort', 'fr' => 'reponse', 'nl' => 'antwoord'],
        'support-resolve' => ['tr' => 'cozuldu', 'en' => 'resolved', 'de' => 'erledigt', 'fr' => 'resolu', 'nl' => 'opgelost'],
        'support-file' => ['tr' => 'ek', 'en' => 'file', 'de' => 'anhang', 'fr' => 'piece-jointe', 'nl' => 'bijlage'],
    ],

    'login' => [
        // Aynı e-posta + IP için dakikadaki deneme; aşılınca bekleme iletisi (hesap var olsun olmasın aynı).
        'attempts_per_minute' => 5,
        // Aynı IP'den tüm e-postalar için dakikadaki deneme.
        'ip_attempts_per_minute' => 20,
        // Bot doğrulaması anahtarları tanımlıysa, aynı IP'den bu kadar hatalı denemeden sonra istenir.
        'captcha_after_failures' => 3,
        // Aynı e-postaya (IP'den bağımsız) saatte bu kadar hatalı denemeden sonra hesap geçici kilitlenir (dağıtık tahmin koruması).
        'account_failures_per_hour' => 20,
        // Hesap kilidinin süresi (dakika); bu sürede doğru parola da kabul edilmez, ileti hesabın varlığını ayırt ettirmez.
        'account_lock_minutes' => 15,
    ],

    // Kayıt, parola ve doğrulama formlarının IP başına saatlik gönderim sınırı.
    'form_attempts_per_hour' => 20,

    // Aynı e-posta adresine saatte gönderilecek en çok hesap iletisi (aşılınca sessizce gönderilmez).
    'mails_per_hour' => 4,

    // Doğrulama bağlantısının ömrü (dakika).
    'verification_minutes' => 60,

    // İki adımlı doğrulama ekranında parola adımının geçerli kaldığı süre (dakika).
    'two_factor_minutes' => 10,

    // Hesabın varlığını süreden sızdırmamak için kayıt ve parola isteğinin en kısa süresi (mikrosaniye).
    'timebox_microseconds' => (int) env('ACCOUNTS_TIMEBOX_MICROSECONDS', 600_000),

];
