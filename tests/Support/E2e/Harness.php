<?php

namespace Tests\Support\E2e;

use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\ProbeOutcome;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Plan;
use App\Models\User;
use App\Services\Accounts\Mail\PasswordLinkMail;
use App\Services\Accounts\Mail\VerifyEmailMail;
use App\Services\Accounts\PasswordRecoveryService;
use App\Services\Accounts\VerificationService;
use App\Services\Monitoring\Engine\HealthEvaluator;
use App\Services\Monitoring\Probe\ProbeResultDto;
use App\Services\Support\Portal\PortalLinks as SupportPortalLinks;
use App\Site\Rendering\Cache\PageCache;
use App\Site\Settings\SiteSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Feature\Support\Portal\PortalTestHelpers;
use Tests\Support\Billing\BillingFixtures;
use Tests\Support\TestSafety;

/**
 * Tarayıcı uçtan uca testlerinin (Playwright) sunucu tarafı yardımcısı.
 *
 * Yalnız `routes/console/e2e.php` tarafından, `E2E_HARNESS` ortam değişkeni açıkken ve ayrılmış test veritabanında
 * kullanılır; her işlem önce `assertSafe()` ile bunu doğrular. Parola ve MFA sırrı çalışma başına üretilip ortamdan
 * gelir, hiçbir dosyaya veya koda yazılmaz.
 */
final class Harness
{
    /** Panel rolleri için oluşturulan hesapların e-posta alan adı (RFC 2606: gerçek bir alan adı değildir). */
    public const EMAIL_DOMAIN = 'example.test';

    /** Başlangıç verisini tamamlayan, tekrar çalıştırılabilir tohumlayıcılar. */
    private const SEEDERS = [
        'CatalogSampleSeeder',
        'BillingSeeder',
        'CmsSystemPagesSeeder',
        'CmsMenuSeeder',
        // Genel site için yayımlı varsayılan içerik: ana sayfa, katalog ve blog duman testleri bunu bekler.
        'CmsDefaultContentSeeder',
        'CmsContentSeeder',
        'SupportDefaultsSeeder',
    ];

    /** Çalışma yalnız ayrılmış test veritabanında yürür; aksi halde hiçbir şey yapılmaz. */
    public static function assertSafe(): void
    {
        if (getenv('E2E_HARNESS') !== '1') {
            throw new RuntimeException('E2E_HARNESS=1 olmadan uçtan uca yardımcıları çalışmaz.');
        }

        TestSafety::assertTestDatabase((string) config('database.connections.'.config('database.default').'.database'), self::primaryDatabase());
    }

    /** Rol e-postası: `e2e-<rol>@example.test`. */
    public static function emailFor(UserRole $role): string
    {
        return 'e2e-'.$role->value.'@'.self::EMAIL_DOMAIN;
    }

    /**
     * Beş rolün hesaplarını ve başlangıç verisini oluşturur (idempotent).
     * Sahip ve Yönetici hesapları zorunlu MFA için kendi TOTP sırlarını alır (aynı 30 sn adımında iki hesabın
     * girişi birbirini engellemesin diye sırlar ayrıdır).
     *
     * @param  array<string, string>  $totpSecrets  rol değeri => Base32 sır (`owner`, `admin`)
     */
    public static function prepare(string $password, array $totpSecrets): void
    {
        self::assertSafe();

        if ($password === '' || count(array_filter($totpSecrets)) < 2) {
            throw new InvalidArgumentException('Parola ve ayrıcalıklı roller için MFA sırları boş olamaz.');
        }

        foreach (self::SEEDERS as $seeder) {
            Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\'.$seeder, '--force' => true]);
        }

        foreach (UserRole::cases() as $role) {
            $user = User::query()->firstOrNew(['email' => self::emailFor($role)]);
            $user->fill(['name' => 'E2E '.$role->value, 'password' => $password, 'locale' => config('locales.default')]);
            $user->forceFill([
                'role' => $role,
                'is_active' => true,
                'password_changed_at' => now(),
                'app_authentication_secret' => $role->isPrivileged() ? $totpSecrets[$role->value] : null,
            ])->save();
        }
    }

    /** Tohumlanan etkin planlardan ilkini satışa açar (ödeme sayfası senaryoları) ve kodunu döndürür. */
    public static function sellPlan(): string
    {
        self::assertSafe();

        $plan = Plan::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $plan->forceFill(['is_purchasable' => true])->save();

        return (string) $plan->code;
    }

    /** Yeni bir müşteri ve ona bağlı doğrulanmış hesap oluşturur; giriş e-postasını döndürür (parola fabrikanınkidir). */
    public static function profileAccount(): string
    {
        self::assertSafe();

        return self::accountFor(BillingFixtures::customer());
    }

    /**
     * Ödenmiş bir satın alması olan müşterinin giriş e-postasını döndürür. Satın alma senaryosu sabit plan ve modül
     * kodları açtığından bir koşuda yalnız bir kez kurulur; sonraki çağrılar aynı müşteriyi kullanır.
     */
    public static function invoicesAccount(): string
    {
        self::assertSafe();

        $email = 'e2e-invoices@'.self::EMAIL_DOMAIN;
        $customer = Customer::query()->where('email', $email)->first();

        if ($customer === null) {
            PurchaseScenario::captureNotifications();
            $scenario = new PurchaseScenario;
            $scenario->purchase();

            $customer = $scenario->customer;
            $customer->forceFill(['email' => $email])->save();
        }

        return self::accountFor($customer->refresh());
    }

    /** Hesabın e-postasıyla gönderilecek doğrulama ya da parola bağlantısı (posta kutusu yerine). */
    public static function accountLink(string $kind, string $email): string
    {
        self::assertSafe();

        $account = CustomerAccount::findByEmail($email) ?? throw new InvalidArgumentException('Hesap bulunamadı.');
        Mail::fake();

        $kind === 'verify'
            ? app(VerificationService::class)->send($account)
            : app(PasswordRecoveryService::class)->request($email, (string) $account->locale);

        $class = $kind === 'verify' ? VerifyEmailMail::class : PasswordLinkMail::class;
        $mail = Mail::queued($class)->last() ?? throw new RuntimeException('Bağlantı iletisi kuyruğa girmedi.');

        return (string) $mail->url;
    }

    /** Parola jetonlarının bekleme süresini sıfırlar (aynı adrese art arda bağlantı istenebilsin). */
    public static function forgetResetTokens(): void
    {
        self::assertSafe();

        DB::table((string) config('auth.passwords.customers.table'))->delete();
    }

    /** E-posta adresine bağlı (yoksa yeni) doğrulanmış müşteri hesabı. */
    private static function accountFor(Customer $customer): string
    {
        $account = CustomerAccount::query()->where('customer_id', $customer->getKey())->first()
            ?? CustomerAccount::factory()->forCustomer($customer)->create();

        return $account->email;
    }

    /** Sayfa ön getirme ayarını değiştirir ve önceki değeri döndürür. */
    public static function speculation(string $value): string
    {
        self::assertSafe();

        $settings = app(SiteSettings::class);
        $previous = $settings->speculation_rules;
        $settings->speculation_rules = $value;
        $settings->save();
        app(PageCache::class)->flush();

        return $previous;
    }

    /** Yeni bir destek talebi açıp jetonlu takip adresini döndürür (yanıt formu senaryoları). */
    public static function ticketLink(): string
    {
        self::assertSafe();

        [$ticket, $token] = PortalTestHelpers::ticketWithToken('e2e-ticket@'.self::EMAIL_DOMAIN);

        return app(SupportPortalLinks::class)->ticket($ticket, $token);
    }

    /**
     * Tüm tabloların satır sayısı (ad => sayı); koşu öncesi/sonrası artık veri karşılaştırması için.
     *
     * @return array<string, int>
     */
    public static function counts(?string $connection = null): array
    {
        $counts = [];

        foreach (Schema::connection($connection)->getTableListing() as $table) {
            $name = str_contains($table, '.') ? substr($table, (int) strrpos($table, '.') + 1) : $table;

            try {
                $counts[$name] = DB::connection($connection)->table($name)->count();
            } catch (QueryException) {
                // Başka bir çalışmanın migration'ı tabloyu listeleme ile sayma arasında ekleyip kaldırmış olabilir.
                continue;
            }
        }

        ksort($counts);

        return $counts;
    }

    /**
     * Hesap tablosunun parmak izi (kimlik, e-posta, parola özeti, rol, durum, güncelleme zamanı); yönetim hesabının
     * koşu boyunca değişmediğini kanıtlamak için (`$email` verilirse yalnız o hesap). Yalnız okur, ham değer döndürmez.
     */
    public static function usersFingerprint(?string $connection = null, ?string $email = null): string
    {
        $rows = DB::connection($connection)->table('users')->orderBy('id')
            ->when($email !== null, fn ($query) => $query->where('email', $email))
            ->get(['id', 'email', 'password', 'role', 'is_active', 'updated_at', 'deleted_at']);

        return hash('sha256', (string) json_encode($rows));
    }

    /**
     * Yalnız okuma sorgusu (SELECT); doğrulamalarda veritabanı durumunu okumak içindir.
     *
     * @param  list<mixed>  $bindings
     * @return list<array<string, mixed>>
     */
    public static function select(string $sql, array $bindings = []): array
    {
        self::assertSafe();

        if (! preg_match('/^\s*select\s/i', $sql) || str_contains($sql, ';')) {
            throw new InvalidArgumentException('Yalnız tek bir SELECT sorgusuna izin verilir.');
        }

        return array_map(fn (object $row): array => (array) $row, DB::select($sql, $bindings));
    }

    /** `.env` içindeki asıl (geliştirme) veritabanı adı; test veritabanıyla karışmasın diye kullanılır. */
    private static function primaryDatabase(): ?string
    {
        $env = base_path('.env');
        $lines = is_file($env) ? (file($env, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []) : [];

        foreach ($lines as $line) {
            if (str_starts_with($line, 'DB_DATABASE=')) {
                return trim(substr($line, 12), " \"'");
            }
        }

        return null;
    }

    /**
     * Gerçek izleme motoruna `$times` kez ağsız bir denetim sonucu verir (`ok`, `slow` veya `fail`): durum makinesi,
     * olaylar ve bildirimler üretimdekiyle aynı yoldan işler; yalnız ağ çağrısı yerine sonuç enjekte edilir
     * (denetim hedefleri yalnız 80/443 portundadır, yerel test örneği bu portlara bağlanamaz).
     */
    public static function observe(string $monitorPublicId, string $outcome, int $times = 1): void
    {
        self::assertSafe();

        // Yönetim adresi okunur anahtar taşır (`izleyici-2`): sondaki sayı kayıt numarasıdır; ULID de kabul edilir.
        $monitor = preg_match('/(?:^|-)(\d+)$/', $monitorPublicId, $found) === 1
            ? InstallationMonitor::query()->findOrFail((int) $found[1])
            : InstallationMonitor::query()->where('public_id', $monitorPublicId)->firstOrFail();
        $evaluator = app(HealthEvaluator::class);
        $outcomeCase = ProbeOutcome::from($outcome);

        for ($i = 0; $i < $times; $i++) {
            $at = CarbonImmutable::now();
            $result = match ($outcomeCase) {
                ProbeOutcome::Fail => ProbeResultDto::failed(ProbeFailure::Timeout, $at, 10000),
                ProbeOutcome::Slow => new ProbeResultDto(ProbeOutcome::Slow, $at, httpStatus: 200, latencyMs: 5000),
                ProbeOutcome::Ok => new ProbeResultDto(ProbeOutcome::Ok, $at, httpStatus: 200, latencyMs: 120),
            };

            $evaluator->onProbe($monitor->refresh(), $result);
        }
    }
}
