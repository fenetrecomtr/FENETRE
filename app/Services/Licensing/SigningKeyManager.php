<?php

namespace App\Services\Licensing;

use App\Enums\Licensing\LicenseStatus;
use App\Enums\Licensing\SigningKeyStatus;
use App\Models\License;
use App\Models\LicenseSigningKey;
use App\Services\Licensing\Exceptions\SigningKeyException;
use App\Services\Licensing\Exceptions\SigningUnavailable;
use App\Services\Licensing\Release\ReleaseVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use OpenSSLAsymmetricKey;

/**
 * İmza anahtarlarının yaşam döngüsü ve özel anahtar erişimi.
 *
 * Özel anahtar veritabanında, `.env` içinde, `storage/` altında ve depoda ASLA bulunmaz: proje kökü dışındaki
 * bir dizinde `{kid}.pem` (0400) dosyasıdır. Dizin yalnızca yapılandırma/ortam değişkeninden (yol) gelir.
 * Genel anahtar `license_signing_keys` tablosundadır. Özel anahtar belleğe yalnızca imzalama anında okunur;
 * günlüğe, istisna mesajına ve cevaba hiçbir koşulda girmez.
 *
 * Rotasyon "kohort" modelidir: ERP istemcisi tek genel anahtar gömdüğü için lisans, ancak yeni genel anahtarı
 * taşıyan sürüme geçtiğini bildirince yeni anahtara bağlanır (`promoteToNextKey`).
 */
final class SigningKeyManager
{
    private const KID_PATTERN = '/^[a-z0-9-]{1,32}$/D';

    private const MIN_BITS = 2048;

    /** Etkin anahtar; yoksa null. */
    public function activeKey(): ?LicenseSigningKey
    {
        return LicenseSigningKey::query()->where('status', SigningKeyStatus::Active)->first();
    }

    /** Lisansın cevaplarını imzalayacak anahtar: lisansa bağlı anahtar, yoksa etkin anahtar. */
    public function keyFor(?License $license): ?LicenseSigningKey
    {
        return $license->signingKey ?? $this->activeKey();
    }

    /**
     * Özel anahtarı dosyadan okur. Anahtar yok/okunamıyor/bozuksa `SigningUnavailable` (503) fırlatır;
     * hata ayrıntısı (yol, OpenSSL mesajı) dışarı sızmaz.
     */
    public function privateKey(LicenseSigningKey $key): OpenSSLAsymmetricKey
    {
        try {
            $path = $this->privateKeyPath($key->kid);
            $pem = is_file($path) && is_readable($path) ? file_get_contents($path) : false;
            $resource = $pem === false ? false : openssl_pkey_get_private($pem, $this->passphrase());
        } catch (SigningKeyException) {
            throw SigningUnavailable::signingUnavailable();
        } finally {
            $this->drainOpenSslErrors();
        }

        return $resource instanceof OpenSSLAsymmetricKey ? $resource : throw SigningUnavailable::signingUnavailable();
    }

    /**
     * Yeni RSA anahtar çifti üretir: özel anahtar dizine 0400 yazılır, genel anahtar veritabanına eklenir.
     * İlk anahtar (ya da `$next=false` iken etkin anahtar yoksa) etkin olur; aksi halde `next` verilmelidir.
     */
    public function generate(string $kid, int $bits, bool $next = false, ?string $minClientVersion = null): LicenseSigningKey
    {
        if (preg_match(self::KID_PATTERN, $kid) !== 1) {
            throw SigningKeyException::because('invalid_kid');
        }

        if ($bits < self::MIN_BITS) {
            throw SigningKeyException::because('bits_too_small', ['bits' => self::MIN_BITS]);
        }

        $hasActive = $this->activeKey() !== null;

        if ($next && ! ReleaseVersion::isValid($minClientVersion)) {
            throw SigningKeyException::because('min_client_version_required');
        }

        if (! $next && $hasActive) {
            throw SigningKeyException::because('active_exists');
        }

        if (LicenseSigningKey::query()->where('kid', $kid)->exists()) {
            throw SigningKeyException::because('kid_taken');
        }

        $directory = $this->prepareDirectory();
        $path = $this->privateKeyPath($kid);

        if (file_exists($path)) {
            throw SigningKeyException::because('file_exists');
        }

        [$privatePem, $publicPem] = $this->createPair($bits);
        $this->writePrivateKey($directory, $path, $privatePem);

        try {
            return LicenseSigningKey::query()->create([
                'kid' => $kid,
                'algorithm' => 'rsa-sha256',
                'public_key_pem' => $publicPem,
                'fingerprint' => $this->fingerprint($publicPem),
                'status' => $next ? SigningKeyStatus::Next : SigningKeyStatus::Active,
                'min_client_version' => $next ? $minClientVersion : null,
                'activated_at' => $next ? null : now(),
            ]);
        } catch (\Throwable $exception) {
            // Veritabanı kaydı başarısızsa dizinde sahipsiz özel anahtar bırakılmaz.
            @unlink($path);

            throw $exception;
        }
    }

    /**
     * `next` anahtarı etkin yapar, eski etkin anahtarı emekli eder. Eski anahtarı hâlâ kullanan (yeni genel
     * anahtara geçmemiş) lisans varken, `$force` verilmedikçe reddedilir.
     */
    public function activate(LicenseSigningKey $key, bool $force = false): LicenseSigningKey
    {
        if ($key->status !== SigningKeyStatus::Next) {
            throw SigningKeyException::because('not_next');
        }

        // Etkinleştirilen anahtar GERÇEKTEN imzalayabilmeli: dosya yok/izinsiz/parmak izi uyuşmuyor ya da deneme
        // imzası atılamıyorsa `force` ile bile reddedilir (aksi halde tüm lisanslar 503 `signing_unavailable` alırdı).
        if (! $this->isUsable($key)) {
            throw SigningKeyException::because('next_unusable');
        }

        $remaining = $this->remainingLicenseCount($key);

        if ($remaining > 0 && ! $force) {
            throw SigningKeyException::because('licenses_remaining', ['count' => $remaining]);
        }

        return DB::transaction(function () use ($key): LicenseSigningKey {
            // Aynı anda tek etkin anahtar kuralı için önce eskisi emekli edilir.
            LicenseSigningKey::query()->where('status', SigningKeyStatus::Active)->get()
                ->each(fn (LicenseSigningKey $old) => $old->update(['status' => SigningKeyStatus::Retired, 'retired_at' => now()]));

            $key->update(['status' => SigningKeyStatus::Active, 'activated_at' => now(), 'min_client_version' => null]);

            return $key;
        });
    }

    /** Etkin olmayan anahtarı emekli eder; ona bağlı lisans varken reddedilir. Dosya silinmez. */
    public function retire(LicenseSigningKey $key): LicenseSigningKey
    {
        if ($key->status === SigningKeyStatus::Active) {
            throw SigningKeyException::because('cannot_retire_active');
        }

        if ($key->licenses()->exists()) {
            throw SigningKeyException::because('licenses_pinned');
        }

        $key->update(['status' => SigningKeyStatus::Retired, 'retired_at' => now()]);

        return $key;
    }

    /**
     * `next` anahtara henüz geçmemiş ETKİN ve süresi dolmamış lisans sayısı; rotasyon ilerleme göstergesi ve
     * `force` gerektiren eşik. Askıdaki/süresi dolmuş lisanslar sayılmaz (bkz. `idleLicenseCount`).
     */
    public function remainingLicenseCount(LicenseSigningKey $next): int
    {
        return $this->notMovedTo($next)
            ->where('status', LicenseStatus::Active)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->count();
    }

    /** `next` anahtara geçmemiş ama etkin olmayan (askıda ya da süresi dolmuş) lisans sayısı; rotasyonda geride kalırlar. */
    public function idleLicenseCount(LicenseSigningKey $next): int
    {
        return $this->notMovedTo($next)->count() - $this->remainingLicenseCount($next);
    }

    /**
     * Rotasyon tamamlanınca eski anahtara bağlı kalacak, iptal edilmemiş lisansların özeti (onaydan önce gösterilir).
     *
     * @return Collection<int, License>
     */
    public function strandedLicenses(LicenseSigningKey $next, int $limit = 50): Collection
    {
        return $this->notMovedTo($next)->orderBy('id')->limit($limit)->get(['id', 'public_id', 'key_hint', 'status', 'expires_at']);
    }

    /** @return Builder<License> */
    private function notMovedTo(LicenseSigningKey $next): Builder
    {
        return License::query()
            ->where('status', '!=', LicenseStatus::Revoked)
            ->where(fn ($query) => $query->whereNull('signing_key_id')->orWhere('signing_key_id', '!=', $next->getKey()));
    }

    /** Anahtarın özel dosyası sağlam (varlık, izin, parmak izi) ve deneme imzası atılabiliyor mu? */
    public function isUsable(LicenseSigningKey $key): bool
    {
        return $this->fileIssues($key) === [] && $this->canSign($key);
    }

    /** Anahtar dosyasıyla deneme imzası atılabiliyor mu? (Ayrıntı dışarı sızmaz.) */
    private function canSign(LicenseSigningKey $key): bool
    {
        try {
            $private = $this->privateKey($key);
        } catch (SigningUnavailable) {
            return false;
        }

        $signed = openssl_sign('license-key-activation-probe', $signature, $private, OPENSSL_ALGO_SHA256);
        $this->drainOpenSslErrors();

        return $signed;
    }

    /**
     * İstemci, yeni genel anahtarı taşıyan sürüme geçtiğini bildirdiyse lisansı `next` anahtara bağlar.
     * Çağıran, cevabı imzalamadan ÖNCE çağırmalıdır: istemci yeni genel anahtarı taşıyan sürümü bildirdiği için bu
     * isteğin cevabı da yeni anahtarla imzalanmalıdır (eski anahtarla imzalanan cevabı istemci artık doğrulamayabilir).
     */
    public function promoteToNextKey(License $license, string $clientVersion): bool
    {
        $next = LicenseSigningKey::query()->where('status', SigningKeyStatus::Next)->first();

        if ($next === null || $license->signing_key_id === $next->getKey()) {
            return false;
        }

        if ($next->min_client_version === null || version_compare($clientVersion, $next->min_client_version, '<')) {
            return false;
        }

        $license->forceFill(['signing_key_id' => $next->getKey()])->save();
        $license->setRelation('signingKey', $next);

        return true;
    }

    /**
     * Anahtar dizini ve dosyalarının sağlığı. Boş liste = sağlıklı.
     *
     * @return list<array{kid: ?string, code: string}>
     */
    public function health(): array
    {
        $issues = [];

        try {
            $directory = $this->directory();
        } catch (SigningKeyException) {
            return [['kid' => null, 'code' => 'directory_unsafe']];
        }

        if (! is_dir($directory)) {
            return [['kid' => null, 'code' => 'directory_missing']];
        }

        if ($this->isLoosePermission($directory)) {
            $issues[] = ['kid' => null, 'code' => 'directory_permissions'];
        }

        if ($this->activeKey() === null) {
            $issues[] = ['kid' => null, 'code' => 'no_active_key'];
        }

        $keys = LicenseSigningKey::query()->whereIn('status', [SigningKeyStatus::Active, SigningKeyStatus::Next])->get();

        foreach ($keys as $key) {
            $issues = [...$issues, ...$this->fileIssues($key)];
        }

        return $issues;
    }

    /** Genel anahtarın DER biçiminin SHA-256 özeti (küçük harfli hex). */
    public function fingerprint(string $publicPem): string
    {
        $der = base64_decode((string) preg_replace('/-----[A-Z ]+-----|\s+/', '', $publicPem), true);

        return hash('sha256', $der === false ? $publicPem : $der);
    }

    /**
     * @return list<array{kid: ?string, code: string}>
     */
    private function fileIssues(LicenseSigningKey $key): array
    {
        $path = $this->privateKeyPath($key->kid);

        if (! is_file($path) || ! is_readable($path)) {
            return [['kid' => $key->kid, 'code' => 'file_missing']];
        }

        $issues = $this->isLoosePermission($path) ? [['kid' => $key->kid, 'code' => 'file_permissions']] : [];

        try {
            $private = $this->privateKey($key);
            $details = openssl_pkey_get_details($private);
            $matches = is_array($details) && is_string($details['key'] ?? null)
                && hash_equals($key->fingerprint, $this->fingerprint($details['key']));
        } catch (SigningUnavailable) {
            return [...$issues, ['kid' => $key->kid, 'code' => 'file_unreadable']];
        }

        return $matches ? $issues : [...$issues, ['kid' => $key->kid, 'code' => 'fingerprint_mismatch']];
    }

    /** Grup veya diğer kullanıcılar için herhangi bir izin biti açık mı? */
    private function isLoosePermission(string $path): bool
    {
        clearstatcache(true, $path);

        return (fileperms($path) & 0077) !== 0;
    }

    /** @return array{0: string, 1: string} [özel PEM, genel PEM] */
    private function createPair(int $bits): array
    {
        $resource = openssl_pkey_new(['private_key_bits' => $bits, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

        if ($resource === false || ! openssl_pkey_export($resource, $privatePem, $this->passphrase())) {
            $this->drainOpenSslErrors();

            throw SigningKeyException::because('generation_failed');
        }

        $details = openssl_pkey_get_details($resource);

        return [$privatePem, (string) ($details['key'] ?? '')];
    }

    /** Özel anahtarı önce geçici dosyaya, 0400 izniyle yazıp yerine taşır (hiçbir an gevşek izinle görünmez). */
    private function writePrivateKey(string $directory, string $path, string $pem): void
    {
        $previousMask = umask(0077);
        $temporary = tempnam($directory, 'key');
        umask($previousMask);

        if ($temporary === false || file_put_contents($temporary, $pem) === false || ! chmod($temporary, 0400) || ! rename($temporary, $path)) {
            if (is_string($temporary)) {
                @unlink($temporary);
            }

            throw SigningKeyException::because('write_failed');
        }
    }

    /** Dizini doğrular; yoksa 0700 ile oluşturur. */
    private function prepareDirectory(): string
    {
        $directory = $this->directory();

        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw SigningKeyException::because('write_failed');
        }

        return $directory;
    }

    /**
     * Yapılandırılmış anahtar dizini. Zorunludur, mutlak olmalı, `..` içermemeli ve proje kökünün
     * (dolayısıyla `storage/` ve `public/` dizinlerinin) dışında kalmalıdır.
     */
    private function directory(): string
    {
        $directory = config('licensing.signing.keys_directory');

        if (! is_string($directory) || $directory === '') {
            throw SigningKeyException::because('directory_not_configured');
        }

        if (! str_starts_with($directory, '/') || in_array('..', explode('/', $directory), true)) {
            throw SigningKeyException::because('directory_unsafe');
        }

        $directory = rtrim($directory, '/');
        $existing = $directory;

        while (! file_exists($existing) && $existing !== '/') {
            $existing = dirname($existing);
        }

        $resolved = rtrim((string) realpath($existing), '/').substr($directory, strlen($existing));
        $project = rtrim((string) realpath(base_path()), '/');

        if ($resolved === $project || str_starts_with($resolved.'/', $project.'/')) {
            throw SigningKeyException::because('directory_unsafe');
        }

        return $directory;
    }

    private function privateKeyPath(string $kid): string
    {
        if (preg_match(self::KID_PATTERN, $kid) !== 1) {
            throw SigningKeyException::because('invalid_kid');
        }

        return $this->directory().'/'.$kid.'.pem';
    }

    /** Parola dosyasının İÇERİĞİ (parolanın kendisi hiçbir yapılandırma dosyasında yoktur); yoksa null. */
    private function passphrase(): ?string
    {
        $file = config('licensing.signing.passphrase_file');

        if (! is_string($file) || $file === '') {
            return null;
        }

        $content = is_readable($file) ? file_get_contents($file) : false;

        return $content === false ? throw SigningUnavailable::signingUnavailable() : rtrim($content, "\r\n");
    }

    /** OpenSSL hata kuyruğunu boşaltır (sonraki çağrıya bayat hata sızmasın, ayrıntı dışarı çıkmasın). */
    private function drainOpenSslErrors(): void
    {
        while (openssl_error_string() !== false) {
            // Kuyruk tükenene kadar okunur.
        }
    }
}
