<?php

return [
    'sudo' => [
        'title' => 'Parolanızı Doğrulayın',
        'description' => 'Bu işlem hassastır. Devam etmek için parolanızı yeniden girin; doğrulama kısa süre geçerli kalır.',
        'confirm' => 'Doğrula',
        'password' => 'Parola',
        'helper' => 'Hassas işlemler için parolanızı yeniden girmeniz gerekir.',
        'required' => 'Bu işlem için parolanızı yeniden doğrulamanız gerekir.',
        'failed' => 'Parola doğrulanamadı.',
        'confirmed' => 'Parola doğrulandı.',
    ],
    'mail' => [
        'greeting' => 'Merhaba :name,',
        'invitation' => [
            'subject' => ':brand yönetim paneline davet edildiniz',
            'intro' => ':brand yönetim paneli için :role rolüyle bir hesap açıldı. Hesabınızı kullanmaya başlamak için parolanızı belirleyin.',
            'action' => 'Parolamı Belirle',
            'expires' => 'Bu bağlantı :hours saat geçerlidir ve yalnızca bir kez kullanılabilir.',
            'ignore' => 'Bu daveti beklemiyorsanız bu e-postayı yok sayabilirsiniz.',
        ],
        'reset' => [
            'subject' => ':brand parola sıfırlama bağlantısı',
            'intro' => 'Bir yönetici hesabınız için parola sıfırlama başlattı. Yeni parolanızı aşağıdaki bağlantıdan belirleyin.',
            'action' => 'Parolamı Sıfırla',
            'expires' => 'Bu bağlantı :minutes dakika geçerlidir ve yalnızca bir kez kullanılabilir.',
            'ignore' => 'Bu işlemi beklemiyorsanız lütfen yöneticinizle iletişime geçin.',
        ],
        'mfa_reset' => [
            'subject' => ':brand hesabınızın MFA’sı sıfırlandı',
            'intro' => 'Hesabınızın çok adımlı doğrulaması (MFA) bir yönetici tarafından sıfırlandı. Bir sonraki girişte MFA’yı yeniden kurmanız istenecek.',
            'warning' => 'Bu işlemi beklemiyorsanız parolanızı değiştirin ve hemen yöneticinize bildirin.',
        ],
        'locked' => [
            'subject' => 'Hesabınız geçici olarak kilitlendi',
            'intro' => 'Hesabınıza çok sayıda hatalı giriş denendiği için hesap geçici olarak kilitlendi. Bu girişleri siz yaptıysanız kilit süresi dolunca tekrar deneyebilirsiniz; beklemek istemiyorsanız aşağıdaki bağlantıyla kilidi hemen açabilirsiniz.',
            'action' => 'Kilidi Aç',
            'expires' => 'Bu bağlantı :minutes dakika geçerlidir.',
            'warning' => 'Bu denemeleri siz yapmadıysanız kilidi açtıktan sonra parolanızı değiştirin ve yöneticinize bildirin.',
        ],
        'email_changed' => [
            'subject' => ':brand hesabınızın e-posta adresi değiştirildi',
            'intro' => 'Hesabınıza bağlı e-posta adresi değiştirildi. Bu e-posta eski adresinize bilgi olarak gönderilmiştir.',
            'warning' => 'Bu değişikliği siz yapmadıysanız hemen yöneticinize bildirin.',
        ],
        'new_device' => [
            'subject' => ':brand hesabınıza yeni bir cihazdan giriş yapıldı',
            'intro' => 'Hesabınıza daha önce kullanılmamış bir cihaz veya tarayıcıyla giriş yapıldı.',
            'details' => 'IP adresi: :ip — Tarayıcı: :agent',
            'warning' => 'Bu giriş size ait değilse parolanızı hemen değiştirin ve yöneticinize bildirin.',
        ],
    ],
    'unlock' => [
        'title' => 'Hesap Kilidini Aç',
        'description' => 'Hesabınızın kilidini açmak için onaylayın. Bu işlemden sonra giriş sayfasından normal şekilde oturum açabilirsiniz.',
        'confirm' => 'Kilidi Aç',
    ],
    'alert' => [
        'title' => 'Hesaba yönelik hatalı giriş denemeleri',
        'subject' => ':brand güvenlik uyarısı',
        'body' => '“:name” hesabına çok sayıda hatalı giriş denemesi yapıldı ve hesap geçici olarak kilitlendi.',
    ],
];
