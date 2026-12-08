<?php

namespace App\Console\Commands\Site;

use App\Site\Rendering\Cache\PageCache;
use App\Support\Media\FileNamer;
use App\Support\Media\MediaMove;
use App\Support\Media\MediaRelocator;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * `site:media-relayout`: mevcut site medyasını klasör haritasına (`App\Support\Media\MediaFolders`) taşır.
 *
 * Varsayılan kuru çalıştırmadır: plan yazılır, hiçbir şey değişmez. `--apply` ile dosyalar taşınır ve kayıtlar
 * güncellenir. Komut yıkıcı değildir (dosya silinmez) ve idempotenttir: düzendeki kayıtlar tekrar işlenmez.
 */
class MediaRelayout extends Command
{
    protected $signature = 'site:media-relayout {--apply : Planı uygular (verilmezse yalnız plan gösterilir)}';

    protected $description = 'Site medyasını klasör haritasına taşır (varsayılan: kuru çalıştırma)';

    public function handle(MediaRelocator $relocator, PageCache $pageCache): int
    {
        $moves = $relocator->plan();

        if ($moves === []) {
            $this->components->info(__('site_media.command.nothing'));

            return self::SUCCESS;
        }

        $this->table(
            [__('site_media.command.collection'), __('site_media.command.from'), __('site_media.command.to')],
            array_map(fn (MediaMove $move): array => [$move->collection, $move->fromPath, $move->toPath()], $moves),
        );

        $meaningless = array_filter($moves, fn (MediaMove $move): bool => ctype_digit(FileNamer::stem($move->toFileName)));

        if ($meaningless !== []) {
            $this->components->warn(__('site_media.command.meaningless', ['count' => count($meaningless)]));
        }

        if (! $this->option('apply')) {
            $this->components->info(__('site_media.command.dry_run', ['count' => count($moves)]));

            return self::SUCCESS;
        }

        $failed = 0;

        foreach ($moves as $move) {
            try {
                $relocator->apply($move);
            } catch (RuntimeException $error) {
                $failed++;
                $this->components->error($error->getMessage());
            }
        }

        // Önbellekteki sayfalar eski görsel yollarını içerir; taşımadan sonra boşaltılır.
        $pageCache->flush();

        $this->components->info(__('site_media.command.applied', ['count' => count($moves) - $failed]));

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
