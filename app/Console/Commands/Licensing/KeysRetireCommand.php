<?php

namespace App\Console\Commands\Licensing;

use App\Models\LicenseSigningKey;
use App\Services\Licensing\Exceptions\SigningKeyException;
use App\Services\Licensing\KeyRotation\KeyRotationException;
use App\Services\Licensing\KeyRotation\KeyRotationService;
use Illuminate\Console\Command;

/** Etkin olmayan imza anahtarını emekli eder. Bağlı lisans varken reddedilir; özel anahtar dosyası silinmez. */
final class KeysRetireCommand extends Command
{
    protected $signature = 'licensing:keys:retire {kid : Emekli edilecek anahtarın kimliği}';

    protected $description = 'Etkin olmayan bir imza anahtarını emekli eder (dosyası silinmez)';

    public function handle(KeyRotationService $rotation): int
    {
        $key = LicenseSigningKey::query()->where('kid', (string) $this->argument('kid'))->first();

        if ($key === null) {
            $this->error(__('license_releases.commands.key_not_found'));

            return self::FAILURE;
        }

        try {
            $rotation->retire($key);
        } catch (SigningKeyException|KeyRotationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(__('license_releases.commands.retired', ['kid' => $key->kid]));

        return self::SUCCESS;
    }
}
