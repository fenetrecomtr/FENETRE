<?php

namespace App\Console\Commands;

use App\Support\DesignSystem\AdoptionReport;
use Illuminate\Console\Command;

/** Ürün görünümlerinde tasarım sistemi benimsenme oranını dizin dizin gösterir (CI'da ilerleme çıktısı). */
class DesignAdoptionCommand extends Command
{
    protected $signature = 'design:adoption {--fail-on-raw : Ham etiket ya da satır içi stil bulunursa hata koduyla çıkar}';

    protected $description = 'Ürün görünümlerinde x-ui bileşen çağrısı, ham etiket ve satır içi stil sayılarını dizin başına listeler';

    public function handle(AdoptionReport $report): int
    {
        $rows = $report->byDirectory();
        $raw = 0;

        foreach ($rows as $directory => $row) {
            $raw += $row['raw'] + $row['styles'];
            $this->components->twoColumnDetail(
                __('console.design.adoption_directory', ['directory' => $directory, 'files' => $row['files']]),
                __('console.design.adoption_row', ['components' => $row['components'], 'raw' => $row['raw'], 'styles' => $row['styles']]),
            );
        }

        $this->newLine();
        $this->components->info(__('console.design.adoption_total', ['count' => $raw]));

        return $this->option('fail-on-raw') && $raw > 0 ? self::FAILURE : self::SUCCESS;
    }
}
