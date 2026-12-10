<?php

namespace App\Services\Ops\Health\Checks;

use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;
use Closure;
use Illuminate\Support\Facades\Storage;

/** Boş disk yüzdesi: uygulama diski ve yedek diski. %15 altı uyarı, %5 altı kritik (daha kötü olan geçerlidir). */
final class DiskSpaceCheck implements HealthCheck
{
    private const WARNING_PERCENT = 15.0;

    private const CRITICAL_PERCENT = 5.0;

    /** @param  Closure(string): (float|null)|null  $measure  Dizinin boş yüzdesini ölçen işlev; verilmezse disk sürücüsü okunur (test için değiştirilebilir). */
    public function __construct(private readonly ?Closure $measure = null) {}

    public function key(): HealthCheckKey
    {
        return HealthCheckKey::DiskSpace;
    }

    public function run(): HealthResult
    {
        $application = $this->freePercent(base_path());
        $backups = $this->freePercent($this->backupPath());
        $lowest = min(array_filter([$application, $backups], fn (?float $value): bool => $value !== null) ?: [null]);

        if ($lowest === null) {
            return HealthResult::unknown('unreadable');
        }

        $metrics = [
            'free_percent' => round($lowest, 1),
            'application_free_percent' => $application === null ? null : round($application, 1),
            'backup_free_percent' => $backups === null ? null : round($backups, 1),
        ];

        return match (true) {
            $lowest < self::CRITICAL_PERCENT => HealthResult::critical('low', $metrics),
            $lowest < self::WARNING_PERCENT => HealthResult::warning('low', $metrics),
            default => HealthResult::ok('ok', $metrics),
        };
    }

    /** Yedek diskinin kök dizini (yerel sürücü değilse null: yüzde ölçülemez). */
    private function backupPath(): ?string
    {
        $disk = (string) config('ops.backup.disk', 'backups');

        return config("filesystems.disks.{$disk}.driver") === 'local' && is_dir(Storage::disk($disk)->path(''))
            ? Storage::disk($disk)->path('')
            : null;
    }

    private function freePercent(?string $path): ?float
    {
        if ($path === null) {
            return null;
        }

        if ($this->measure !== null) {
            return ($this->measure)($path);
        }

        $free = @disk_free_space($path);
        $total = @disk_total_space($path);

        return $free === false || $total === false || $total <= 0 ? null : $free / $total * 100;
    }
}
