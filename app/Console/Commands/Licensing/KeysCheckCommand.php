<?php

namespace App\Console\Commands\Licensing;

use App\Services\Licensing\SigningKeyManager;
use Illuminate\Console\Command;

/** İmza anahtar dizini ve dosyalarının sağlığını (varlık, izin, parmak izi) denetler; sorun varsa hata koduyla çıkar. */
final class KeysCheckCommand extends Command
{
    protected $signature = 'licensing:keys:check';

    /** @var list<string> Eski komut adı (tek komut ailesi: `licensing:keys:*`). */
    protected $aliases = ['license:keys:check'];

    protected $description = 'İmza anahtar dizinini ve dosya izinlerini denetler';

    public function handle(SigningKeyManager $manager): int
    {
        $issues = $manager->health();

        if ($issues === []) {
            $this->info(__('license.keys.healthy'));

            return self::SUCCESS;
        }

        $this->table(
            [__('license.keys.columns.key'), __('license.keys.columns.issue')],
            array_map(fn (array $issue): array => [$issue['kid'] ?? '-', __('license.keys.issues.'.$issue['code'])], $issues),
        );

        return self::FAILURE;
    }
}
