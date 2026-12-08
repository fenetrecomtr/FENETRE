<?php

namespace App\Services\Monitoring\Status\Checks;

use Illuminate\Contracts\Container\Container;

/**
 * Bileşenlere atanabilen iç denetimlerin beyaz listesi. Veritabanındaki `check_class` değeri yalnız buradaki
 * sınıflardan biri olabilir; böylece yönetici formu rastgele sınıf çalıştıramaz.
 */
final class ComponentCheckRegistry
{
    /** @var list<class-string<ComponentCheck>> */
    private const CHECKS = [
        LicenseApiCheck::class,
        UpdateDeliveryCheck::class,
        WebsiteCheck::class,
        SupportCheck::class,
    ];

    public function __construct(private readonly Container $container) {}

    /**
     * Seçim listesi için sınıf => ekran adı.
     *
     * @return array<class-string<ComponentCheck>, string>
     */
    public function options(): array
    {
        $options = [];

        foreach (self::CHECKS as $class) {
            $options[$class] = __('monitoring_status.checks.'.class_basename($class));
        }

        return $options;
    }

    public function allows(?string $class): bool
    {
        return $class !== null && in_array($class, self::CHECKS, true);
    }

    /** Beyaz listedeki sınıfın örneğini verir; listede yoksa null. */
    public function resolve(?string $class): ?ComponentCheck
    {
        return $this->allows($class) ? $this->container->make($class) : null;
    }
}
