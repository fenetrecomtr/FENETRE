<?php

namespace App\Console\Commands\Ops;

use App\Models\Ops\BackupRun;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Deploy\EnvChecker;
use App\Services\Ops\Deploy\EnvCheckResult;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Üretim ortam dosyasını doğrular: zorunlu anahtarlar, hata ayıklama kapalı, güvenli çerez/vekil, sır dosyası
 * izinleri ve port düzeni. Hiçbir ortam değeri çıktıya yazılmaz. Başarısız denetim varsa çıkış kodu 1'dir.
 */
class DeployEnvCheck extends Command
{
    protected $signature = 'ops:env:check
        {--env-file= : Doğrulanacak .env dosyası (varsayılan proje .env)}
        {--root= : Sürüm dizinleri kökü; verilirse sır yolları releases/ dışında olmalıdır}
        {--probe-ports : Portların yerelde dinlenip dinlenmediğini de dener}
        {--release-dir= : Sürüm dizini; derlenmiş varlıklar ve public/storage bağı da sınanır}
        {--allow-test-database : Veritabanı adında _testing bulunmasına izin verir (yalnız yayın provası)}
        {--extensions : Gerekli PHP uzantılarını ve süreç işlevlerinin açık olduğunu da sınar}
        {--strict : Uyarıları da başarısızlık sayar}';

    protected $description = 'Üretim .env dosyasını doğrular (zorunlu anahtarlar, izinler, port düzeni)';

    public function handle(EnvChecker $checker): int
    {
        $file = (string) ($this->option('env-file') ?: base_path('.env'));

        if (! is_file($file)) {
            $this->components->error(__('ops_deploy.env.file_missing'));

            return self::FAILURE;
        }

        $results = $checker->check(
            EnvChecker::parse((string) file_get_contents($file)),
            $file,
            $this->option('root') ?: null,
            (bool) $this->option('probe-ports'),
            $this->option('release-dir') ?: null,
            (bool) $this->option('extensions'),
            (bool) $this->option('allow-test-database'),
        );

        $results[] = $this->backupAge();

        $this->table(
            [__('ops_deploy.env.column_key'), __('ops_deploy.env.column_status'), __('ops_deploy.env.column_detail')],
            array_map(fn (EnvCheckResult $result): array => [$result->subject, strtoupper($result->status), $result->message()], $results),
        );

        $failed = EnvChecker::hasFailures($results)
            || ($this->option('strict') && array_any($results, fn (EnvCheckResult $result): bool => $result->status === EnvCheckResult::Warn));

        $failed
            ? $this->components->error(__('ops_deploy.env.failed'))
            : $this->components->info(__('ops_deploy.env.passed'));

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** Son başarılı yedeğin yaşı: yapılandırılan saati aşarsa (ya da hiç yoksa) uyarı; veritabanı erişilemezse atlanır. */
    private function backupAge(): EnvCheckResult
    {
        try {
            $last = BackupRun::query()->whereIn('status', [BackupStatus::Succeeded, BackupStatus::Verified])->max('finished_at');
        } catch (Throwable) {
            return new EnvCheckResult('backup_age', EnvCheckResult::Ok, 'backup_age_unknown');
        }

        $fresh = $last !== null && now()->diffInHours(Carbon::parse($last), true) <= (int) config('ops.deploy.max_backup_age_hours');

        return new EnvCheckResult('backup_age', $fresh ? EnvCheckResult::Ok : EnvCheckResult::Warn, $fresh ? 'backup_age_ok' : 'backup_age_stale');
    }
}
