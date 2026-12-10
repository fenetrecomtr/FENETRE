<?php

namespace App\Console\Commands;

use App\Services\Panel\PanelPathManager;
use App\Support\Panel\PanelPath;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Panel adresini sunucudan gösterir ve değiştirir. Yeni adres unutulursa ya da panele erişilemezse kurtarma yolu
 * `--reset`'tir; veritabanı elle ya da yedekten değiştirildiyse `--sync` aynayı tazeler.
 */
class PanelPathCommand extends Command
{
    protected $signature = 'panel:path
        {--raw : Yalnız yürürlükteki adresi yazdır (betikler için)}
        {--set= : Yeni adres (panelle aynı doğrulama)}
        {--reset : Varsayılan adrese dön}
        {--sync : Aynayı veritabanındaki ayardan tazele}';

    protected $description = 'Yönetim paneli adresini gösterir, değiştirir veya varsayılana döndürür';

    public function handle(PanelPathManager $manager): int
    {
        if ($this->option('raw')) {
            $this->line(PanelPath::resolve());

            return self::SUCCESS;
        }

        $changed = $this->option('reset') || $this->option('sync') || $this->option('set') !== null;

        try {
            if ($this->option('reset')) {
                if (! $manager->reset()) {
                    $this->warn(__('console.panel_reset_unsaved'));
                }
            } elseif ($this->option('set') !== null) {
                $manager->change((string) $this->option('set'));
            } elseif ($this->option('sync')) {
                PanelPath::refreshMirror();
            }
        } catch (ValidationException|RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->show();

        if ($changed) {
            $this->info(__('console.panel_changed'));
        }

        return self::SUCCESS;
    }

    private function show(): void
    {
        $path = PanelPath::resolve();
        $stored = PanelPath::stored();

        $this->line(__('console.panel_address', ['url' => PanelPath::url('', $path)]));
        $this->line(__('console.panel_login', ['url' => PanelPath::url('login', $path)]));

        if ($stored !== $path) {
            $this->warn(__('console.panel_out_of_sync', ['stored' => $stored ?? '-']));
        }
    }
}
