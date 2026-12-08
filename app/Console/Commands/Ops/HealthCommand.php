<?php

namespace App\Console\Commands\Ops;

use App\Services\Ops\Health\HealthRunner;
use App\Services\Ops\Health\HealthStatus;
use App\Services\Ops\Health\SchedulerHeartbeat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;

/**
 * Sağlık denetimlerini çalıştırır, sonuçları kaydeder ve yazdırır. Dağıtım sonrası duman testinde ve zamanlayıcıda
 * kullanılır: `--fail-on` eşiğine ulaşan en kötü durumda çıkış kodu 1 olur.
 */
class HealthCommand extends Command
{
    protected $signature = 'ops:health
        {--json : Sonucu JSON olarak yazdırır}
        {--fail-on=critical : Bu durum ve daha kötüsünde çıkış kodu 1 olur (warning|critical|never)}
        {--scheduled : Zamanlayıcıdan çağrıldığını bildirir (zamanlayıcı nabzını yazar)}
        {--signed-url= : Denetimleri çalıştırmaz; verilen dakika boyunca geçerli imzalı /health/detailed bağlantısı yazdırır}';

    protected $description = 'Sağlık denetimlerini çalıştırır ve sonuçları kaydeder';

    public function handle(HealthRunner $runner, SchedulerHeartbeat $heartbeat): int
    {
        if ($this->option('signed-url') !== null) {
            return $this->printSignedUrl((int) $this->option('signed-url'));
        }

        if ($this->option('scheduled')) {
            $heartbeat->beat();
        }

        $results = $runner->run();
        $summary = $runner->summarize($results);

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'status' => $summary->overall->value,
                'counts' => $summary->counts,
                'checks' => $results->map(fn ($result): array => ['status' => $result->status->value, 'code' => $result->message_code, 'metrics' => $result->metrics ?? (object) []])->all(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            $this->table(
                [__('ops_panel.health.columns.check'), __('ops_panel.health.columns.status'), __('ops_panel.health.columns.message')],
                $results->map(fn ($result): array => [$result->check_key->label(), $result->status->getLabel(), $result->message()])->values()->all(),
            );
        }

        return $this->exceeds($summary->overall) ? self::FAILURE : self::SUCCESS;
    }

    /** `--fail-on` eşiği aşıldı mı? */
    private function exceeds(HealthStatus $overall): bool
    {
        return match ((string) $this->option('fail-on')) {
            'never' => false,
            'warning' => $overall->severity() >= HealthStatus::Warning->severity(),
            default => $overall->severity() >= HealthStatus::Critical->severity(),
        };
    }

    private function printSignedUrl(int $minutes): int
    {
        if ($minutes < 1 || $minutes > 1440) {
            $this->error(__('ops_panel.health.signed_url.invalid_minutes'));

            return self::INVALID;
        }

        $this->line(URL::temporarySignedRoute('ops.health.detailed', now()->addMinutes($minutes)));

        return self::SUCCESS;
    }
}
