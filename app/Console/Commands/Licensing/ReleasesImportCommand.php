<?php

namespace App\Console\Commands\Licensing;

use App\Enums\Licensing\ReleaseStatus;
use App\Services\Licensing\Release\ReleaseChannel;
use App\Services\Licensing\Release\ReleaseDraft;
use App\Services\Licensing\Release\ReleaseException;
use App\Services\Licensing\Release\ReleasePublisher;
use Illuminate\Console\Command;

/**
 * Sürüm paketini komut satırından içe aktarır (panel yükleme sınırlarını aşan büyük paketler için). Paket özel diske
 * KOPYALANIR (özgün adı korunur), incelenir ve taslak olarak kaydedilir; `--publish` ile hemen yayımlanır.
 * Değişiklik günlüğü `--changelog` ile verilen JSON dosyasından okunur: `{"tr": "...", "en": "...", ...}`.
 */
final class ReleasesImportCommand extends Command
{
    protected $signature = 'licensing:releases:import
        {version : Sürüm numarası (MAJOR.MINOR.PATCH)}
        {file : ZIP paketinin yolu}
        {--channel=stable : Yayın kanalı (stable|beta)}
        {--min-from= : Bu sürümden düşük kurulumlar doğrudan atlayamaz}
        {--notes= : Yönetici notu}
        {--rollout=100 : Kademeli yayın: sürümün sunulacağı lisans yüzdesi (1-100)}
        {--changelog= : Dil koduna göre değişiklik günlüğü içeren JSON dosyası}
        {--publish : İnceleme geçerse hemen yayımlar}';

    protected $description = 'Güncelleme paketini içe aktarır, inceler ve taslak (ya da --publish ile yayında) olarak kaydeder';

    public function handle(ReleasePublisher $publisher): int
    {
        $channel = ReleaseChannel::tryFrom((string) $this->option('channel'));

        if ($channel === null) {
            $this->error(__('license_releases.errors.channel_invalid'));

            return self::FAILURE;
        }

        try {
            $draft = new ReleaseDraft($channel, $this->option('min-from') ?: null, $this->option('notes') ?: null, $this->changelog(), (int) $this->option('rollout'));
            $release = $publisher->register((string) $this->argument('version'), (string) $this->argument('file'), basename((string) $this->argument('file')), $draft);

            // Komut satırında inceleme kuyruğu beklenmez: paket burada, eşzamanlı işlenir (iş sonradan gelirse atlar).
            $release = $publisher->process($release);

            if ($release->status === ReleaseStatus::Failed) {
                $this->error(__('license_releases.commands.import_failed', ['reason' => __('license_releases.errors.'.$release->failure_reason)]));

                return self::FAILURE;
            }

            $this->info(__('license_releases.commands.imported', ['version' => $release->version, 'sha256' => $release->sha256]));

            if ($this->option('publish')) {
                $publisher->publish($release);
                $this->info(__('license_releases.commands.published', ['version' => $release->version]));
            }
        } catch (ReleaseException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, string>
     *
     * @throws ReleaseException
     */
    private function changelog(): array
    {
        $path = $this->option('changelog');

        if (! is_string($path) || $path === '') {
            return [];
        }

        $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (! is_array($decoded) || array_filter($decoded, fn ($text): bool => ! is_string($text)) !== []) {
            throw ReleaseException::because('changelog_file_invalid');
        }

        return $decoded;
    }
}
