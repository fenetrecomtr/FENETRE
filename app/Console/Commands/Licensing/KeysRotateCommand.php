<?php

namespace App\Console\Commands\Licensing;

use App\Console\Commands\Licensing\Concerns\ResolvesKeyOptions;
use App\Services\Licensing\Exceptions\SigningKeyException;
use App\Services\Licensing\KeyRotation\KeyRotationException;
use App\Services\Licensing\KeyRotation\KeyRotationService;
use Illuminate\Console\Command;

/**
 * İmza anahtarı rotasyonu (kohort modeli). Seçenek yokken yeni anahtarı "sıradaki" olarak hazırlar
 * (`--min-client-version` zorunlu); `--complete` ile sıradaki anahtarı etkinleştirir, eskisini emekli eder
 * (geçiş penceresi boyunca doğrulama kümesinde kalır) ve paket imzalarını yeniler. Özel anahtar hiçbir yere basılmaz.
 */
final class KeysRotateCommand extends Command
{
    use ResolvesKeyOptions;

    protected $signature = 'licensing:keys:rotate
        {--kid= : Yeni anahtar kimliği (boşsa otomatik)}
        {--bits= : RSA bit uzunluğu (boşsa yapılandırmadaki değer)}
        {--min-client-version= : Yeni genel anahtarı taşıyan ilk ERP sürümü (X.Y.Z)}
        {--complete : Sıradaki anahtarı etkinleştirir ve eskisini emekli eder}
        {--force : --complete için: henüz geçmeyen lisans olsa da etkinleştirir}';

    protected $description = 'İmza anahtarı rotasyonunu başlatır ya da (--complete) tamamlar';

    public function handle(KeyRotationService $rotation): int
    {
        try {
            return $this->option('complete') ? $this->completeRotation($rotation) : $this->stageRotation($rotation);
        } catch (SigningKeyException|KeyRotationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    private function stageRotation(KeyRotationService $rotation): int
    {
        $key = $rotation->stage($this->keyId(), $this->keyBits(), (string) $this->option('min-client-version'));

        $this->info(__('license_releases.commands.staged', ['kid' => $key->kid, 'version' => $key->min_client_version]));
        $this->line(__('license_releases.commands.fingerprint', ['fingerprint' => $key->fingerprint]));
        $this->newLine();
        $this->line($key->public_key_pem);

        return self::SUCCESS;
    }

    private function completeRotation(KeyRotationService $rotation): int
    {
        $result = $rotation->complete(force: (bool) $this->option('force'));

        $this->info(__('license_releases.commands.completed', ['kid' => $result['key']->kid, 'count' => $result['resigned']]));

        return self::SUCCESS;
    }
}
