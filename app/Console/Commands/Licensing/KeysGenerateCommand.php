<?php

namespace App\Console\Commands\Licensing;

use App\Console\Commands\Licensing\Concerns\ResolvesKeyOptions;
use App\Services\Licensing\Exceptions\SigningKeyException;
use App\Services\Licensing\KeyRotation\KeyRotationService;
use Illuminate\Console\Command;

/**
 * İLK etkin imza anahtarını üretir. Özel anahtar yalnızca yapılandırılan dizine (0400) yazılır; veritabanına,
 * `.env` dosyasına ve ekrana/günlüğe girmez. Genel anahtar ERP paketine konulmak üzere basılır.
 * Etkin anahtar varken rotasyon için `licensing:keys:rotate` kullanılır.
 */
final class KeysGenerateCommand extends Command
{
    use ResolvesKeyOptions;

    protected $signature = 'licensing:keys:generate
        {--kid= : Anahtar kimliği (küçük harf, rakam, tire; boşsa otomatik)}
        {--bits= : RSA bit uzunluğu (boşsa yapılandırmadaki değer)}';

    /** @var list<string> Eski komut adı (tek komut ailesi: `licensing:keys:*`). */
    protected $aliases = ['license:keys:generate'];

    protected $description = 'İlk etkin imza anahtarını üretir (özel anahtar yalnızca anahtar dizinine yazılır)';

    public function handle(KeyRotationService $rotation): int
    {
        try {
            $key = $rotation->initialize($this->keyId(), $this->keyBits());
        } catch (SigningKeyException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(__('license_releases.commands.generated', ['kid' => $key->kid]));
        $this->line(__('license_releases.commands.fingerprint', ['fingerprint' => $key->fingerprint]));
        $this->newLine();
        $this->line($key->public_key_pem);

        return self::SUCCESS;
    }
}
