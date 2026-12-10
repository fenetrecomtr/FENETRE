<?php

namespace Tests\Feature\Monitoring\Engine;

use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\ProbeOutcome;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Probe\CertificateReader;
use App\Services\Monitoring\Probe\HostResolver;
use App\Services\Monitoring\Probe\ProbeResultDto;
use Carbon\CarbonImmutable;

/** Motor testlerinin ortak yardımcıları: sahte DNS/sertifika okuyucu ve hazır sonuç üreticileri. */
final class EngineFixtures
{
    /** Verilen alan adı -> IP tablosunu çözen sahte DNS çözümleyici kurar (tabloda olmayan ad genel bir IP'ye çözülür; çözülemeyen ad için tabloya boş liste verilir). */
    public static function fakeDns(array $records = []): void
    {
        app()->instance(HostResolver::class, new class($records) implements HostResolver
        {
            /** @param  array<string, list<string>>  $records */
            public function __construct(private array $records) {}

            public function resolve(string $host): array
            {
                return $this->records[$host] ?? ['93.184.216.34'];
            }
        });
    }

    /** Sertifika bitişini sabit bir tarih olarak dönen sahte okuyucu. */
    public static function fakeCertificate(?CarbonImmutable $expiresAt): void
    {
        app()->instance(CertificateReader::class, new class($expiresAt) implements CertificateReader
        {
            public function __construct(private ?CarbonImmutable $expiresAt) {}

            public function expiresAt(string $host, string $ip, int $timeoutSeconds): ?CarbonImmutable
            {
                return $this->expiresAt;
            }
        });
    }

    public static function ok(?CarbonImmutable $at = null, int $latencyMs = 120): ProbeResultDto
    {
        return new ProbeResultDto(ProbeOutcome::Ok, $at ?? CarbonImmutable::now(), httpStatus: 200, latencyMs: $latencyMs);
    }

    public static function fail(?CarbonImmutable $at = null, ProbeFailure $failure = ProbeFailure::Connect): ProbeResultDto
    {
        return new ProbeResultDto(ProbeOutcome::Fail, $at ?? CarbonImmutable::now(), $failure);
    }

    /** Domain'i olan, denetimi açık, henüz sinyal almamış izleyici. */
    public static function monitor(array $attributes = []): InstallationMonitor
    {
        return InstallationMonitor::factory()->create($attributes + ['state' => 'pending']);
    }
}
