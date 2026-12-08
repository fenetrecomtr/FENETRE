<?php

namespace App\Services\Integration\Sweeps;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tarama kayıt defteri ve yürütücüsü. Yeni bir tarama eklemek için sınıfı `SWEEPS` listesine yazmak yeterlidir.
 * Bir taramanın hatası diğerlerini durdurmaz: hata günlüğe yazılır, sonuçta `null` (başarısız) görünür.
 */
final class SweepRunner
{
    /** @var list<class-string<Sweep>> */
    public const SWEEPS = [
        LicenseCheckFailureSweep::class,
        WebhookDisabledSweep::class,
        ApiTokenAbuseSweep::class,
        MessageHealthSweep::class,
        SmsBalanceSweep::class,
        LicenseExpirySweep::class,
        InvoiceOverdueSweep::class,
        ApiTokenExpirySweep::class,
        SecurityTxtSweep::class,
        PwaHealthSweep::class,
    ];

    public function __construct(private readonly Container $container) {}

    /** @return list<Sweep> */
    public function sweeps(?SweepGroup $group = null): array
    {
        $sweeps = array_map(fn (string $class): Sweep => $this->container->make($class), self::SWEEPS);

        return array_values(array_filter($sweeps, fn (Sweep $sweep): bool => $group === null || $sweep->group() === $group));
    }

    /**
     * @return array<string, int|null> Tarama adı (çözülemeyen taramada sınıf adı) => gönderilen bildirim sayısı (hata verdiyse null)
     */
    public function run(?SweepGroup $group = null, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $results = [];

        foreach (self::SWEEPS as $class) {
            $name = $class;

            try {
                $sweep = $this->container->make($class);
                $name = $sweep->name();

                if ($group === null || $sweep->group() === $group) {
                    $results[$name] = $sweep->run($now);
                }
            } catch (Throwable $exception) {
                Log::warning('integration.sweep_failed', ['sweep' => $name, 'exception' => $exception::class, 'message' => $exception->getMessage()]);
                $results[$name] = null;
            }
        }

        return $results;
    }
}
