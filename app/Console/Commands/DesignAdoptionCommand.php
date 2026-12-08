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
                "{$directory} ({$row['files']} görünüm)",
                "bileşen {$row['components']} · ham etiket {$row['raw']} · satır içi stil {$row['styles']}",
            );
        }

        $this->newLine();
        $this->components->info('Ham etiket ve satır içi stil toplamı: '.$raw.' (hedef 0; kalanlar test istisna tablosundadır).');

        return $this->option('fail-on-raw') && $raw > 0 ? self::FAILURE : self::SUCCESS;
    }
}
