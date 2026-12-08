<?php

namespace App\Console\Commands\Ops;

use App\Models\Ops\BackupRun;
use App\Services\Ops\Backup\BackupException;
use App\Services\Ops\Backup\BackupMessages;
use App\Services\Ops\Backup\BackupSettings;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\BackupType;
use App\Services\Ops\Backup\DatabaseRestorer;
use App\Services\Ops\Backup\RestoreTargetGuard;
use Illuminate\Console\Command;

/**
 * Bir veritabanı yedeğini hedef veritabanına geri yükler.
 *
 * Güvenlik katmanları: (1) dosya özeti yüklemeden önce doğrulanır, (2) varsayılan hedef üretimden ayrı doğrulama
 * veritabanıdır ve hedef `RestoreTargetGuard`'dan geçer, (3) canlı veritabanının üstüne yazmak ayrıca
 * `--overwrite-live` ister, (4) üretim ortamında her çalıştırma `--force` bayrağı ister (etkileşimli soru yok:
 * betik ve zamanlayıcı da aynı kuralı izler).
 */
class BackupRestoreCommand extends Command
{
    protected $signature = 'ops:restore
        {backup? : Yedek kimliği (ULID); boşsa en son doğrulanmış veritabanı yedeği}
        {--database= : Hedef veritabanı (varsayılan: doğrulama veritabanı)}
        {--overwrite-live : Hedef canlı veritabanıysa, üzerine yazmayı açıkça onaylar}
        {--force : Üretim ortamında geri yüklemeyi onaylar (üretimde zorunludur)}';

    protected $description = 'Veritabanı yedeğini hedef veritabanına geri yükler (üretimde --force, canlıya yazmak için --overwrite-live gerekir)';

    public function handle(BackupSettings $settings, RestoreTargetGuard $guard, DatabaseRestorer $restorer): int
    {
        $run = $this->resolve();

        if ($run === null || $run->type !== BackupType::Database || ! $run->hasFile()) {
            $this->error(__('ops_panel.backups.cli.not_found'));

            return self::FAILURE;
        }

        $target = (string) ($this->option('database') ?: $settings->verifyDatabase());

        try {
            $guard->assertAllowed($target, (bool) $this->option('overwrite-live'));
        } catch (BackupException $exception) {
            $this->error(BackupMessages::forCode($exception->reason));

            return self::FAILURE;
        }

        if (app()->isProduction() && ! $this->option('force')) {
            $this->error(__('ops_panel.backups.cli.production_requires_force'));

            return self::FAILURE;
        }

        try {
            if (! $restorer->checksumMatches($run)) {
                $this->error(BackupMessages::forCode('checksum_mismatch'));

                return self::FAILURE;
            }

            $restorer->recreate($target);
            $restorer->load($run, $target);
        } catch (BackupException $exception) {
            $this->error(BackupMessages::forCode($exception->reason));

            return self::FAILURE;
        }

        $this->info(__('ops_panel.backups.cli.restored', ['file' => $run->file_name]));

        return self::SUCCESS;
    }

    private function resolve(): ?BackupRun
    {
        $id = $this->argument('backup');

        if (is_string($id) && $id !== '') {
            return BackupRun::query()->where('public_id', $id)->first();
        }

        return BackupRun::query()->where('type', BackupType::Database)->where('status', BackupStatus::Verified)->latest('started_at')->latest('id')->first();
    }
}
