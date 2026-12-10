<?php

namespace App\Support\Comms;

use App\Services\Comms\Drivers\NamedMailerTransport;
use App\Services\Comms\Transport\MailTransportManager;
use App\Services\Comms\Transport\SmsGatewayManager;
use App\Settings\CommsSettings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Spatie\LaravelSettings\Exceptions\MissingSettings;

/**
 * Panelden girilen iletişim ayarlarını çalışma anı yapılandırmasına (`mail.*`, `comms.*`) uygular.
 *
 * Ortam (`.env`) değerleri varsayılandır; panelde doldurulan alan onun yerine geçer, boş alan ortamı bozmaz.
 * Gönderim hattı bu sınıfı tembel çağırır (`ensureApplied()`): ayar tablosu yalnız iletişim kullanan isteklerde okunur.
 * Uygulama kapsayıcıda tek örnektir; her süreçte (ve her testte) ayarlar en çok bir kez uygulanır.
 */
class RuntimeCommsConfig
{
    /** Panelden kurulan SMTP profillerinin Laravel mailer adları (yedekleme sırasıyla). */
    public const MAILER_PRIMARY = 'comms_primary';

    public const MAILER_SECONDARY = 'comms_secondary';

    /** Ayar sürümünün paylaşılan önbellekteki anahtarı: ayarı kaydeden süreç yazar, uzun ömürlü işçiler okur. */
    private const VERSION_KEY = 'comms.settings.version';

    /** Panel ayarlarının üzerine yazdığı yapılandırma anahtarları; ortam değerleri ilk uygulamada yakalanır. */
    private const MANAGED_KEYS = [
        'mail.from.address', 'mail.from.name', 'mail.reply_to.address',
        'mail.mailers.'.self::MAILER_PRIMARY, 'mail.mailers.'.self::MAILER_SECONDARY,
        'comms.mail.transports', 'comms.mail.inbound', 'comms.sms',
    ];

    private bool $applied = false;

    /** @var array<string, mixed>|null Panel ayarı uygulanmadan önceki (ortamdan gelen) değerler. */
    private ?array $environmentBaseline = null;

    /** Bu süreçte uygulanan ayar sürümü. */
    private ?string $appliedVersion = null;

    /** Ayarları bu süreçte henüz uygulamadıysa uygular; ayar tablosu hazır değilse (kurulum öncesi) sessizce geçer. */
    public function ensureApplied(): void
    {
        if ($this->applied) {
            return;
        }

        $this->applied = true;
        $this->appliedVersion = $this->storedVersion();
        $this->restoreEnvironmentBaseline();

        try {
            $this->apply(app(CommsSettings::class));
        } catch (QueryException|MissingSettings) {
            // Kurulumdan önce ayar tablosu yoktur: ortam değerleriyle devam edilir.
        }
    }

    /**
     * Ayar kaydedildikten sonra çağrılır: bir sonraki gönderim yeni değerleri kullanır ve yeni bir ayar sürümü
     * yayımlanır; böylece bu süreçten ayrı çalışan kuyruk işçileri de değişikliği bir sonraki işte alır.
     */
    public function refresh(): void
    {
        Cache::forever(self::VERSION_KEY, (string) Str::ulid());

        $this->reload();
    }

    /**
     * Uzun ömürlü süreçler (kuyruk işçisi) her işten önce çağırır: ayar başka bir süreçte değiştiyse yeniden uygular.
     * Döndürülen eski kimlik bilgileri (parola döndürme, sızıntı sonrası iptal) en geç bir sonraki işte bırakılır.
     */
    public function syncWithStore(): void
    {
        if ($this->applied && $this->storedVersion() !== $this->appliedVersion) {
            $this->reload();
        }
    }

    /** Ayarları yeniden uygular ve önceden kurulmuş sürücü/mailer nesnelerini atar (eski kimlik bilgilerini tutmasınlar). */
    private function reload(): void
    {
        $this->applied = false;
        $this->ensureApplied();

        app(SmsGatewayManager::class)->flush();
        app(MailTransportManager::class)->flush();
        Mail::forgetMailers();
    }

    /**
     * Yeniden yüklemede önce ortam değerlerine dönülür: panelde kapatılan/temizlenen ayar (eski SMTP profili, SMS
     * kimlik bilgisi) bir önceki uygulamadan kalmaz. İlk çağrıda yalnız ortam değerleri yakalanır.
     */
    private function restoreEnvironmentBaseline(): void
    {
        if ($this->environmentBaseline === null) {
            $this->environmentBaseline = array_combine(self::MANAGED_KEYS, array_map(fn (string $key): mixed => config($key), self::MANAGED_KEYS));

            return;
        }

        config($this->environmentBaseline);
    }

    private function storedVersion(): ?string
    {
        $version = Cache::get(self::VERSION_KEY);

        return is_string($version) ? $version : null;
    }

    public function apply(CommsSettings $settings): void
    {
        $this->applySender($settings);
        $this->applySmtp($settings);
        $this->applySms($settings);
        $this->applyInbound($settings);
    }

    private function applySender(CommsSettings $settings): void
    {
        if (filled($settings->from_address)) {
            config(['mail.from.address' => $settings->from_address]);
        }

        if (filled($settings->from_name)) {
            config(['mail.from.name' => $settings->from_name]);
        }

        if (filled($settings->reply_to)) {
            config(['mail.reply_to.address' => $settings->reply_to]);
        }
    }

    /** Etkin SMTP profillerini mailer olarak kurar ve yedekleme sırasını (`birincil -> yedek`) belirler. */
    private function applySmtp(CommsSettings $settings): void
    {
        $transports = [];

        foreach ([self::MAILER_PRIMARY => $settings->mail_primary, self::MAILER_SECONDARY => $settings->mail_secondary] as $mailer => $profile) {
            if (! ($profile['enabled'] ?? false) || blank($profile['host'] ?? null)) {
                continue;
            }

            config(["mail.mailers.{$mailer}" => array_filter([
                'transport' => 'smtp',
                'scheme' => ($profile['encryption'] ?? 'tls') === 'ssl' ? 'smtps' : 'smtp',
                'host' => $profile['host'],
                'port' => (int) ($profile['port'] ?? 587),
                'username' => $profile['username'] ?? null,
                'password' => $profile['password'] ?? null,
                'timeout' => (int) ($profile['timeout'] ?? 10),
            ], fn (mixed $value): bool => $value !== null && $value !== '')]);

            $transports[] = NamedMailerTransport::PREFIX.$mailer;
        }

        if ($transports !== []) {
            config(['comms.mail.transports' => $transports]);
        }
    }

    private function applySms(CommsSettings $settings): void
    {
        // `fake` "ortam varsayılanı" demektir; yalnız gerçek bir sürücü seçildiyse ortam değerinin yerine geçer.
        if ($settings->sms_driver !== 'fake') {
            config(['comms.sms.default_driver' => $settings->sms_driver]);
        }

        foreach (['netgsm' => ['usercode', 'password', 'header'], 'twilio' => ['account_sid', 'password', 'from']] as $provider => $fields) {
            foreach ($fields as $field) {
                if (filled($settings->{$provider}[$field] ?? null)) {
                    config(["comms.sms.{$provider}.{$field}" => $settings->{$provider}[$field]]);
                }
            }
        }
    }

    private function applyInbound(CommsSettings $settings): void
    {
        if (blank($settings->imap['host'] ?? null)) {
            return;
        }

        config(['comms.mail.inbound' => array_replace((array) config('comms.mail.inbound'), array_filter([
            'host' => $settings->imap['host'],
            'port' => (int) ($settings->imap['port'] ?? 993),
            'encryption' => $settings->imap['encryption'] ?? 'ssl',
            'username' => $settings->imap['username'] ?? null,
            'password' => $settings->imap['password'] ?? null,
            'folder' => $settings->imap['folder'] ?? 'INBOX',
        ], fn (mixed $value): bool => $value !== null && $value !== ''))]);
    }
}
