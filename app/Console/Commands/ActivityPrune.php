<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Activitylog\Models\Activity;

/**
 * Süresi dolan etkinlik günlüğü kayıtlarını siler. Güvenlik günlükleri (`auth`, `security`) daha uzun,
 * diğerleri varsayılan süre kadar saklanır (`config/security.php`). Günlük, uygulama koduyla tek tek
 * düzenlenemez/silinemez; kayıtlar yalnızca bu komutla süresi dolduğunda kaldırılır.
 */
class ActivityPrune extends Command
{
    protected $signature = 'activity:prune';

    protected $description = 'Saklama süresi dolan etkinlik günlüğü kayıtlarını siler (güvenlik günlükleri 730 gün, diğerleri 365 gün)';

    public function handle(): int
    {
        $securityLogs = (array) config('security.activity.security_logs');
        $securityCutoff = now()->subDays((int) config('security.activity.retention_days.security'));
        $defaultCutoff = now()->subDays((int) config('security.activity.retention_days.default'));

        $deleted = 0;

        Activity::query()
            ->where(fn ($query) => $query
                ->where(fn ($q) => $q->whereIn('log_name', $securityLogs)->where('created_at', '<', $securityCutoff))
                ->orWhere(fn ($q) => $q->where(fn ($inner) => $inner->whereNull('log_name')->orWhereNotIn('log_name', $securityLogs))->where('created_at', '<', $defaultCutoff)))
            ->chunkById(500, function ($activities) use (&$deleted): void {
                $deleted += Activity::query()->whereKey($activities->modelKeys())->delete();
            });

        activity('system')->event('pruned')->withProperty('deleted', $deleted)->log('pruned');

        $this->info($deleted.' etkinlik kaydı silindi.');

        return self::SUCCESS;
    }
}
