<?php

namespace App\Console\Commands\Ops;

use App\Services\Ops\Deploy\PackageBuilder;
use App\Services\Ops\Deploy\PackageFilter;
use App\Services\Ops\Hygiene\HygieneAuditor;
use App\Services\Ops\Hygiene\HygieneFinding;
use Illuminate\Console\Command;

/**
 * Proje klasörü hijyen denetimi: dağınık `.md`, yönetim dizinleri, `.gitignore`/`.gitattributes` sözleşmesi, sırlı
 * `.env.example` ve çöp dosyalar. `--package` ile üretilmiş paket de denetlenir (yasak yol, zorunlu yol). Bulgu varsa
 * çıkış kodu 1'dir; `composer ci` ve dağıtım betikleri bunu kapı olarak kullanır.
 */
class ProjectHygiene extends Command
{
    protected $signature = 'project:hygiene
        {--package= : Denetlenecek üretilmiş paket (.tar.gz)}
        {--root= : Denetlenecek proje kökü (varsayılan: bu proje)}
        {--json : Bulguları JSON olarak yazar}';

    protected $description = 'Proje klasörünü ve (isteğe bağlı) üretilmiş paketi hijyen kurallarına göre denetler';

    public function handle(): int
    {
        $auditor = new HygieneAuditor(new PackageBuilder(new PackageFilter));
        $package = $this->option('package');

        if (is_string($package) && $package !== '' && ! is_file($package)) {
            $this->components->error(__('ops_deploy.hygiene.package_not_found'));

            return self::FAILURE;
        }

        $findings = is_string($package) && $package !== ''
            ? $auditor->auditPackage($package)
            : $auditor->auditSource((string) ($this->option('root') ?: base_path()));

        if ($this->option('json')) {
            $this->line((string) json_encode(array_map(fn (HygieneFinding $finding): array => ['rule' => $finding->rule, 'subject' => $finding->subject], $findings), JSON_UNESCAPED_SLASHES));

            return $findings === [] ? self::SUCCESS : self::FAILURE;
        }

        if ($findings === []) {
            $this->components->info(__('ops_deploy.hygiene.passed'));

            return self::SUCCESS;
        }

        $this->table(
            [__('ops_deploy.hygiene.column_rule'), __('ops_deploy.hygiene.column_subject'), __('ops_deploy.hygiene.column_detail')],
            array_map(fn (HygieneFinding $finding): array => [$finding->rule, $finding->subject, $finding->message()], $findings),
        );
        $this->components->error(__('ops_deploy.hygiene.failed', ['count' => count($findings)]));

        return self::FAILURE;
    }
}
