<?php

namespace App\Services\Ops\Deploy;

use App\Models\Ops\Deployment;
use Illuminate\Support\Facades\Process;

/**
 * Canlı sürümü bir önceki (ya da belirtilen) sürüme geri alır.
 *
 * Veritabanı geri alınmaz (veri kaybı riski): şema, eski kodun çalışmaya devam edeceği biçimde ileri
 * taşınır (expand/contract). Geçişten sonra sunucu kancaları (`ops.deploy.hooks`) isteğe bağlı çalıştırılır.
 */
final class ReleaseRoller
{
    /**
     * @return array{from: string, to: string, hooks: list<string>}
     */
    public function rollback(ReleaseLayout $layout, ?string $target = null, bool $dryRun = false, bool $withHooks = false): array
    {
        $from = $layout->currentRelease() ?? throw DeployException::because('current_unknown');
        $to = $target ?? $this->previousOf($layout, $from);

        if ($to === $from) {
            throw DeployException::because('target_is_current');
        }

        if (! $layout->isValidName($to) || ! in_array($to, $layout->releases(), true)) {
            throw DeployException::because('target_missing', ['release' => $to]);
        }

        $hooks = $withHooks ? array_values(config('ops.deploy.hooks', [])) : [];

        if ($dryRun) {
            return ['from' => $from, 'to' => $to, 'hooks' => $hooks];
        }

        $layout->switchTo($to);
        $this->markRolledBack($from, $to);

        foreach ($hooks as $command) {
            Process::timeout(120)->run($command)->throw();
        }

        return ['from' => $from, 'to' => $to, 'hooks' => $hooks];
    }

    /** Canlı sürümden bir eski sürüm; yoksa hata. */
    private function previousOf(ReleaseLayout $layout, string $current): string
    {
        $older = array_values(array_filter($layout->releases(), fn (string $name): bool => strcmp($name, $current) < 0));

        return $older[0] ?? throw DeployException::because('no_older_release');
    }

    /** Geri alınan sürümün kaydını (varsa ve başarılıysa) `rolled_back` yapar. */
    private function markRolledBack(string $from, string $to): void
    {
        $deployment = Deployment::query()
            ->where('release_directory', $from)
            ->where('status', DeploymentStatus::Succeeded)
            ->latest('id')
            ->first();

        $deployment?->update([
            'status' => DeploymentStatus::RolledBack,
            'finished_at' => now(),
            'notes' => "Geri alındı: {$to}",
        ]);
    }
}
