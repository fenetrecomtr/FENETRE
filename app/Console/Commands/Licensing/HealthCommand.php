<?php

namespace App\Console\Commands\Licensing;

use App\Services\Licensing\Health\LicenseServerHealth;
use Illuminate\Console\Command;

/**
 * Lisans sunucusunun sağlık denetimi: imza anahtarları, `APP_URL`, vekil yapılandırması ve sunucu saati.
 * Hata düzeyinde sorun varsa hata koduyla çıkar (zamanlanmış görev ve dağıtım denetimi için).
 */
final class HealthCommand extends Command
{
    protected $signature = 'licensing:health';

    protected $description = 'Lisans sunucusu sağlığını denetler (anahtarlar, APP_URL, vekil, sunucu saati)';

    public function handle(LicenseServerHealth $health): int
    {
        $issues = $health->issues();

        if ($issues === []) {
            $this->info(__('license.health.healthy'));

            return self::SUCCESS;
        }

        $this->table(
            [__('license.health.columns.severity'), __('license.health.columns.issue')],
            array_map(fn (array $issue): array => [
                __('license.health.severity.'.$issue['severity']),
                $this->describe($issue),
            ], $issues),
        );

        return in_array(LicenseServerHealth::SEVERITY_ERROR, array_column($issues, 'severity'), true) ? self::FAILURE : self::SUCCESS;
    }

    /**
     * İmza anahtarı sorunları anahtar yönetiminin kendi çevirisini kullanır (`license.keys.issues`).
     *
     * @param  array{code: string, severity: string, detail?: string}  $issue
     */
    private function describe(array $issue): string
    {
        if (str_starts_with($issue['code'], 'signing_')) {
            return __('license.keys.issues.'.substr($issue['code'], strlen('signing_'))).(($issue['detail'] ?? '') !== '' ? ' ['.$issue['detail'].']' : '');
        }

        return __('license.health.issues.'.$issue['code'], ['detail' => $issue['detail'] ?? '']);
    }
}
