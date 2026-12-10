<?php

namespace App\Console\Commands;

use App\Support\Lang\LangAudit;
use App\Support\Lang\LangFiles;
use App\Support\Lang\Locales;
use App\Support\Lang\OverrideAwareLoader;
use App\Support\Lang\VendorLangAudit;
use Illuminate\Console\Command;

/** Dil dosyalarını denetler; sorun varsa hata koduyla çıkar (CI için). */
class LangCheck extends Command
{
    protected $signature = 'lang:check
        {--json : Sonucu JSON olarak yazdırır}
        {--no-scan : Kaynak koddaki anahtar kullanımlarını taramaz}
        {--vendor : Filament paket çevirilerinde (lang/vendor geçersiz kılmaları dahil) eksik anahtar arar}';

    protected $description = 'Dil dosyalarında eksik/fazla anahtar, boş değer, yer tutucu uyumsuzluğu ve tanımsız anahtar kullanımı arar (--vendor: Filament paket çevirileri de)';

    public function handle(LangAudit $audit): int
    {
        $issues = $audit->run(scanUsages: ! $this->option('no-scan'));

        if ($this->option('vendor')) {
            $issues = [...$issues, ...$this->vendorAudit()->run(Locales::codes())];
        }

        if ($this->option('json')) {
            $this->line(json_encode(['ok' => $issues === [], 'count' => count($issues), 'issues' => $issues], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return $issues === [] ? self::SUCCESS : self::FAILURE;
        }

        if ($issues === []) {
            $this->info(__('console.lang_check.consistent'));

            return self::SUCCESS;
        }

        $this->table(
            __('console.lang_check.columns'),
            array_map(fn (array $issue): array => array_values($issue), $issues),
        );
        $this->error(trans_choice('console.lang_check.issues_found', count($issues)));

        return self::FAILURE;
    }

    /** Kayıtlı paket ad alanlarından Filament paketlerini denetleyen nesneyi kurar. */
    private function vendorAudit(): VendorLangAudit
    {
        $loader = app('translator')->getLoader();

        return new VendorLangAudit(
            $loader instanceof OverrideAwareLoader ? $loader->namespaces() : [],
            lang_path(LangFiles::VENDOR_DIRECTORY),
            base_path('vendor/filament'),
        );
    }
}
