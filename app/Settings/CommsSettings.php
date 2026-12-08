<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * İletişim ayarları: gönderen kimliği, yedekli SMTP profilleri, SMS sağlayıcıları (NetGSM, Twilio) ve gelen kutusu (IMAP).
 *
 * Parola içeren profiller bütünüyle şifreli saklanır (`encrypted()`); formda hiçbir zaman geri doldurulmaz.
 * Profil alanları sabit anahtarlı dizilerdir (docblock iç tipi kullanılmaz: spatie/laravel-settings docblock'u cast sanır).
 * Anahtar adı `password` olan değer etkinlik günlüğüne hiçbir düzeyde yazılmaz (`config/security.php`).
 */
class CommsSettings extends Settings
{
    /** Desteklenen SMTP şifreleme türleri. */
    public const ENCRYPTIONS = ['tls', 'ssl', 'none'];

    /** Gelen kutusu bağlantı şifrelemeleri. */
    public const IMAP_ENCRYPTIONS = ['ssl', 'tls', 'starttls', 'none'];

    /** SMS sürücü seçenekleri (`fake` = ortam varsayılanı/günlük, `auto` = numaranın ülke koduna göre sağlayıcı). */
    public const SMS_DRIVERS = ['fake', 'netgsm', 'twilio', 'auto'];

    public ?string $from_address;

    public ?string $from_name;

    public ?string $reply_to;

    /**
     * Birincil SMTP: enabled, host, port, encryption, username, password, timeout.
     *
     * @phpstan-var array<string, string|int|bool|null>
     */
    public array $mail_primary;

    /**
     * Yedek SMTP: birincil başarısız olunca denenir; alanlar birincil ile aynıdır.
     *
     * @phpstan-var array<string, string|int|bool|null>
     */
    public array $mail_secondary;

    /**
     * Gelen kutusu (bounce ve destek e-postası): host, port, encryption, username, password, folder.
     *
     * @phpstan-var array<string, string|int|bool|null>
     */
    public array $imap;

    /**
     * NetGSM: usercode, password, header (onaylı gönderici başlığı).
     *
     * @phpstan-var array<string, string|int|bool|null>
     */
    public array $netgsm;

    /**
     * Twilio: account_sid, password (Auth Token), from (numara ya da `MG...` Messaging Service SID).
     *
     * @phpstan-var array<string, string|int|bool|null>
     */
    public array $twilio;

    public string $sms_driver;

    public static function group(): string
    {
        return 'comms';
    }

    /** @return list<string> */
    public static function encrypted(): array
    {
        return ['mail_primary', 'mail_secondary', 'imap', 'netgsm', 'twilio'];
    }

    /**
     * Profil alanlarının boş (sır olmayan) hali.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function emptyProfiles(): array
    {
        $smtp = ['enabled' => false, 'host' => null, 'port' => 587, 'encryption' => 'tls', 'username' => null, 'password' => null, 'timeout' => 10];

        return [
            'mail_primary' => $smtp,
            'mail_secondary' => $smtp,
            'imap' => ['host' => null, 'port' => 993, 'encryption' => 'ssl', 'username' => null, 'password' => null, 'folder' => 'INBOX'],
            'netgsm' => ['usercode' => null, 'password' => null, 'header' => null],
            'twilio' => ['account_sid' => null, 'password' => null, 'from' => null],
        ];
    }
}
