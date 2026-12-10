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
    /** Yanlış yapılandırmanın (0, negatif, sayısal olmayan değer) tüm günlüğü silmesini önleyen asgari saklama süreleri (gün). */
    private const MINIMUM_DEFAULT_DAYS = 30;

    private const MINIMUM_SECURITY_DAYS = 90;

    protected $signature = 'activity:prune';

    protected $description = 'Saklama süresi dolan etkinlik günlüğü kayıtlarını siler';

    public function handle(): int
    {
        $securityLogs = (array) config('security.activity.security_logs');
        $securityDays = (int) config('security.activity.retention_days.security');
        $defaultDays = (int) config('security.activity.retention_days.default');

        if ($securityDays < self::MINIMUM_SECURITY_DAYS || $defaultDays < self::MINIMUM_DEFAULT_DAYS) {
            $this->error(__('console.activity_retention_too_short', ['default' => self::MINIMUM_DEFAULT_DAYS, 'security' => self::MINIMUM_SECURITY_DAYS]));

            return self::FAILURE;
        }

        $securityCutoff = now()->subDays($securityDays);
        $defaultCutoff = now()->subDays($defaultDays);

        $deleted = 0;

        Activity::query()
            ->where(fn ($query) => $query
                ->where(fn ($q) => $q->whereIn('log_name', $securityLogs)->where('created_at', '<', $securityCutoff))
                ->orWhere(fn ($q) => $q->where(fn ($inner) => $inner->whereNull('log_name')->orWhereNotIn('log_name', $securityLogs))->where('created_at', '<', $defaultCutoff)))
            ->chunkById(500, function ($activities) use (&$deleted): void {
                $deleted += Activity::query()->whereKey($activities->modelKeys())->delete();
            });

        activity('system')->event('pruned')->withProperty('deleted', $deleted)->log('pruned');

        $this->info(trans_choice('console.activity_pruned', $deleted));

        return self::SUCCESS;
    }
}
