<?php

namespace App\Services\Monitoring\Status;

use App\Enums\Monitoring\HealthState;
use App\Models\Monitoring\Component;
use App\Models\Monitoring\ComponentDaily;
use App\Services\Monitoring\Live\LiveBroadcaster;
use App\Services\Monitoring\Status\Checks\ComponentCheckRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Bileşenlerin iç denetimlerini çalıştırır, durumu günceller ve geçen süreyi günlük sayaçlara yazar.
 * Dakikada bir çağrılır; sonuç değişirse sayfa önbelleği geçersiz kılınır.
 */
final class ComponentEvaluator
{
    /** Önceki denetimden bu kadar saniyeden uzun süre geçtiyse arada ölçüm yapılamamıştır: boşluk süre sayılmaz. */
    private const MAX_INTERVAL_SECONDS = 180;

    public function __construct(
        private readonly ComponentCheckRegistry $checks,
        private readonly StatusCache $cache,
        private readonly LiveBroadcaster $broadcaster,
    ) {}

    /** Tüm bileşenleri değerlendirir; durumu değişen bileşen sayısını döndürür. */
    public function evaluateAll(?CarbonImmutable $at = null): int
    {
        $at ??= CarbonImmutable::now();
        $changed = 0;

        foreach (Component::query()->orderBy('sort')->get() as $component) {
            $changed += $this->evaluate($component, $at) ? 1 : 0;
        }

        if ($changed > 0) {
            $this->cache->bump();
        }

        return $changed;
    }

    /** Tek bileşeni değerlendirir; görünen durum değiştiyse true. */
    public function evaluate(Component $component, CarbonImmutable $at): bool
    {
        $before = $component->effectiveState();
        $this->recordElapsed($component, $before, $at);

        $state = $this->check($component) ?? $component->state;
        $component->forceFill(['last_evaluated_at' => $at]);

        if ($state !== $component->state) {
            $component->forceFill(['state' => $state, 'state_since' => $at]);
        } elseif ($component->state_since === null) {
            $component->forceFill(['state_since' => $at]);
        }

        // Etkinlik günlüğü gürültüsü olmasın diye ölçüm alanları sessiz kaydedilir.
        $component->saveQuietly();

        $after = $component->effectiveState();

        if ($after !== $before) {
            $this->broadcaster->componentChanged($component, $before);

            return true;
        }

        return false;
    }

    /** İç denetimi çalıştırır; denetim atanmamışsa ya da çökerse null (durum olduğu gibi kalır). */
    private function check(Component $component): ?HealthState
    {
        $check = $this->checks->resolve($component->check_class);

        if ($check === null) {
            return null;
        }

        try {
            return $check->evaluate();
        } catch (Throwable $exception) {
            // Çöken denetim bileşeni 'Down' gösterir; nedeni günlüksüz kalmaz (kod hatası ile gerçek kesinti ayırt edilebilsin).
            Log::warning('monitoring.status.check_failed', [
                'check' => $component->check_class,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return HealthState::Down;
        }
    }

    /** Son değerlendirmeden bu yana geçen süreyi, o sürede geçerli olan durumun sayacına ekler. */
    private function recordElapsed(Component $component, HealthState $state, CarbonImmutable $at): void
    {
        $last = $component->last_evaluated_at;

        if ($last === null || $at->lessThanOrEqualTo($last)) {
            return;
        }

        $seconds = (int) min(abs($last->diffInSeconds($at)), self::MAX_INTERVAL_SECONDS);
        $column = match (PublicStatus::fromHealth($state)) {
            PublicStatus::Operational => 'up_seconds',
            PublicStatus::Degraded, PublicStatus::PartialOutage => 'degraded_seconds',
            PublicStatus::MajorOutage => 'down_seconds',
            PublicStatus::Maintenance => 'maintenance_seconds',
        };

        DB::transaction(function () use ($component, $at, $column, $seconds): void {
            $row = ComponentDaily::query()->firstOrCreate(
                ['component_id' => $component->getKey(), 'day' => $at->utc()->toDateString()],
            );

            ComponentDaily::query()->whereKey($row->getKey())->increment($column, $seconds);
        });
    }
}
