<?php

namespace Tests\Contract;

use App\Enums\Licensing\LicenseStatus;
use App\Models\License;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Contract\Support\ClientRules;
use Tests\Contract\Support\ContractVerifier;
use Tests\Contract\Support\ContractViolation;
use Tests\Contract\Support\PayloadShape;
use Tests\Feature\Licensing\Update\UpdateScenario;
use Tests\TestCase;

/**
 * Sözleşme testlerinin ortak tabanı: etkin lisans, bağlı alan adı, geçici imza anahtarı (testte üretilir, hiçbir
 * dosyaya sır yazılmaz) ve istek/doğrulama yardımcıları. Her test kendi veritabanı işleminde çalışır.
 */
abstract class ContractTestCase extends TestCase
{
    use RefreshDatabase, UpdateScenario;

    /** Sözleşme testlerinde modül talebi için kullanılan örnek satın alma adresi. */
    protected const PURCHASE_URL = 'https://store.example.test/buy';

    protected function setUp(): void
    {
        parent::setUp();

        config(['licensing.defaults.purchase_url' => self::PURCHASE_URL]);
        $this->bootScenario();
    }

    protected function tearDown(): void
    {
        $this->shutdownScenario();

        parent::tearDown();
    }

    /**
     * Ham istek gövdesi: anahtar + alan adı + uca özgü ek alan.
     *
     * @return array<string, string>
     */
    protected function bodyFor(string $action, ?License $license = null, string $domain = self::DOMAIN): array
    {
        $body = ['key' => ($license ?? $this->license)->key, 'domain' => $domain];

        return match (ClientRules::ACTIONS[$action]) {
            'module' => $body + ['module' => 'hr'],
            'version' => $body + ['version' => '1.0.0'],
            default => $body,
        };
    }

    /**
     * Ucu çağırır ve ham zarfı döndürür (200 beklenir).
     *
     * @param  array<string, mixed>|null  $body
     * @return array<string, mixed>
     */
    protected function envelope(string $action, ?array $body = null): array
    {
        return $this->callLicense($action, $body ?? $this->bodyFor($action))->assertOk()->json();
    }

    /**
     * Zarfı istemci kurallarıyla doğrular ve yükü döndürür.
     *
     * @param  array<string, mixed>  $envelope
     * @return array<string, mixed>
     */
    protected function verified(array $envelope, string $action, ?string $key = null, string $domain = self::DOMAIN): array
    {
        return ContractVerifier::verify(
            $envelope,
            $this->signingKey->public_key_pem,
            $key ?? $this->license->key,
            $domain,
            $action,
            serverUrl: (string) config('app.url'),
            allowInsecureLocal: true,
        );
    }

    /**
     * Doğrulayıcıyı çağırır ve ihlalin adını döndürür; ihlal yoksa null.
     *
     * @param  array<string, mixed>  $envelope
     */
    public function violationOf(array $envelope, string $action, ?string $key = null, ?string $domain = null, ?DateTimeInterface $now = null, ?string $pem = null): ?string
    {
        try {
            ContractVerifier::verifySignatureAndBinding(
                $envelope,
                $pem ?? $this->publicKeyPem(),
                $key ?? $this->license->key,
                $domain ?? self::DOMAIN,
                $action,
                Carbon::instance($now ?? now()),
            );
        } catch (ContractViolation $violation) {
            return $violation->getMessage();
        }

        return null;
    }

    /** Etkin imza anahtarının genel kısmı (PEM). */
    public function publicKeyPem(): string
    {
        return $this->signingKey->public_key_pem;
    }

    /** Etkin imza anahtarının geçici özel anahtar dosyası (yalnız testte üretilmiş anahtar). */
    public function privateKeyPath(): string
    {
        return $this->keysDirectory.'/'.$this->signingKey->kid.'.pem';
    }

    /**
     * Verilen anahtar ve alan adıyla ucu çağırır; doğrulanmış yükü döndürür.
     *
     * @param  array<string, string>  $extra  Uca özgü ek istek alanları (`module`, `version`).
     * @return array<string, mixed>
     */
    public function verifiedFor(string $action, string $key, string $domain, array $extra = []): array
    {
        $envelope = $this->envelope($action, ['key' => $key, 'domain' => $domain, ...$extra]);

        return $this->verified($envelope, $action, $key, $domain);
    }

    /**
     * Hata kodu => HTTP durumu ve (varsa) Retry-After değeri; geriye uyumluluk anlık görüntüsünün hata bölümü.
     *
     * @return array<string, array{status: int, retry_after: string|null}>
     */
    public function errorSnapshot(): array
    {
        $post = fn (string $body, string $type = 'application/json') => $this->call('POST', '/'.config('licensing.route_prefix').'/check', [], [], [], ['CONTENT_TYPE' => $type, 'HTTP_ACCEPT' => 'application/json'], $body);
        $valid = ['key' => $this->license->key, 'domain' => self::DOMAIN];

        $responses = [
            'malformed_json' => $post('{bad'),
            'payload_too_large' => $post((string) json_encode(['key' => str_repeat('A', 5000), 'domain' => 'erp.example.test'])),
            'unsupported_media_type' => $post('key=A', 'application/x-www-form-urlencoded'),
            'validation_failed' => $post((string) json_encode(['domain' => 'erp.example.test'])),
            'method_not_allowed' => $this->json('GET', '/'.config('licensing.route_prefix').'/check'),
        ];

        config(['licensing.limits.check_per_hour' => 1]);
        $this->callLicense('check', $valid);
        $responses['rate_limited'] = $this->callLicense('check', $valid);

        unlink($this->privateKeyPath());
        $responses['signing_unavailable'] = $this->callLicense('activate', $valid);

        $snapshot = [];

        foreach ($responses as $code => $response) {
            $snapshot[$code] = ['status' => $response->getStatusCode(), 'retry_after' => $response->headers->has('Retry-After') ? ($code === 'rate_limited' ? 'positive' : $response->headers->get('Retry-After')) : null];
        }

        return $snapshot;
    }

    /**
     * Anlık görüntü senaryolarının güncel alan/tip haritaları.
     *
     * @return array<string, array<string, string>>
     */
    public function contractShapes(): array
    {
        $this->publishRelease('1.1.0');
        $this->makeModule('hr');
        $active = $this->makeLicense(['expires_at' => now()->addYear()]);
        $this->attachToPlan($active->plan, [$this->makeModule('accounting')]);
        $suspended = $this->makeLicense(['status' => LicenseStatus::Suspended]);

        $domain = 'shape.example.test';
        $unknown = 'ZZZZZ-ZZZZZ-ZZZZZ-ZZZZZ-ZZZZZ';

        return [
            'activate.active' => PayloadShape::of($this->verifiedFor('activate', $active->key, $domain)),
            'check.active' => PayloadShape::of($this->verifiedFor('check', $active->key, $domain)),
            'activate.invalid' => PayloadShape::of($this->verifiedFor('activate', $unknown, $domain)),
            'activate.domain_mismatch' => PayloadShape::of($this->verifiedFor('activate', $active->key, 'other.example.test')),
            'check.suspended' => PayloadShape::of($this->verifiedFor('check', $suspended->key, $domain)),
            'module/request.active' => PayloadShape::of($this->verifiedFor('module/request', $active->key, $domain, ['module' => 'hr'])),
            'module/request.invalid' => PayloadShape::of($this->verifiedFor('module/request', $unknown, $domain, ['module' => 'hr'])),
            'update/check.release' => PayloadShape::of($this->verifiedFor('update/check', $active->key, $domain, ['version' => '1.0.0'])),
            'update/check.none' => PayloadShape::of($this->verifiedFor('update/check', $active->key, $domain, ['version' => '1.1.0'])),
            'update/download.release' => PayloadShape::of($this->verifiedFor('update/download', $active->key, $domain, ['version' => '1.0.0'])),
        ];
    }

    /**
     * Elle kurulmuş bir yükü test anahtarıyla imzalar (geçerli imzalı ama sözleşmeye aykırı cevap kalıpları için).
     *
     * @param  array<string, mixed>  $payload  Eksik temel alanlar (`key_hash`, `domain`, `server_time`, `status`, `action`) tamamlanır.
     * @return array{payload: string, signature: string}
     */
    public function signedEnvelope(array $payload, string $action): array
    {
        $payload = [
            'action' => $action,
            'status' => 'active',
            'key_hash' => hash('sha256', $this->license->key),
            'domain' => self::DOMAIN,
            'server_time' => now()->utc()->toIso8601String(),
            ...$payload,
        ];

        $text = (string) json_encode($payload, JSON_THROW_ON_ERROR);
        openssl_sign($text, $signature, openssl_pkey_get_private((string) file_get_contents($this->privateKeyPath())), OPENSSL_ALGO_SHA256);

        return ['payload' => $text, 'signature' => base64_encode($signature)];
    }

    /**
     * Geçerli imzalı ama sözleşmeye aykırı olabilecek bir yükü doğrulayıcıdan geçirir; ihlal adını döndürür (ihlal yoksa `accepted`).
     *
     * @param  array<string, mixed>  $payload
     */
    public function rejectionOf(array $payload, string $action, string $installedVersion = '1.0.0', bool $allowInsecureLocal = false): string
    {
        try {
            ContractVerifier::verify(
                $this->signedEnvelope($payload, $action),
                $this->publicKeyPem(),
                $this->license->key,
                self::DOMAIN,
                $action,
                serverUrl: 'https://license.example.test',
                installedVersion: $installedVersion,
                allowInsecureLocal: $allowInsecureLocal,
            );
        } catch (ContractViolation $violation) {
            return $violation->getMessage();
        }

        return 'accepted';
    }
}
