<?php

namespace App\Services\Licensing;

use App\Enums\Licensing\ModuleRequestStatus;
use App\Models\License;
use App\Models\LicenseModuleRequest;
use App\Models\Module;
use App\Services\Licensing\Events\LicenseModuleRequested;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * ERP'den gelen modül satın alma talebi. Bilinen, aktif ve henüz sahip olunmayan modül için talep açılır
 * (tekrar çağrı yeni satır açmaz, sayacı artırır) ve satın alma adresi döner. Diğer durumlarda talep açılmaz
 * ve adres dönmez; istemci kendi yedek yoluna düşer.
 */
final class ModuleRequestService
{
    public function __construct(
        private readonly EntitlementResolver $entitlements,
        private readonly LicenseOptions $options,
    ) {}

    /** @return ?string Satın alma adresi (https) ya da null. */
    public function request(License $license, string $moduleKey, RequestContext $context): ?string
    {
        $module = Module::query()->where('key', $moduleKey)->where('is_active', true)->first();

        if ($module === null || in_array($moduleKey, $this->entitlements->keysFor($license), true)) {
            return null;
        }

        $this->recordRequest($license, $module, $context);

        return $this->purchaseUrl($license, $module);
    }

    private function recordRequest(License $license, Module $module, RequestContext $context): void
    {
        // Eşzamanlı ilk çağrılarda unique ihlali olursa ikinci turda mevcut açık talep artırılır.
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                DB::transaction(function () use ($license, $module, $context): void {
                    $open = LicenseModuleRequest::query()
                        ->where('license_id', $license->getKey())
                        ->where('module_id', $module->getKey())
                        ->whereIn('status', [ModuleRequestStatus::Open, ModuleRequestStatus::InProgress])
                        ->lockForUpdate()
                        ->first();

                    if ($open !== null) {
                        LicenseModuleRequest::withoutTimestamps(fn () => $open->forceFill([
                            'request_count' => $open->request_count + 1,
                            'last_requested_at' => now(),
                            'last_ip' => $context->ip,
                        ])->saveQuietly());

                        return;
                    }

                    $request = new LicenseModuleRequest([
                        'status' => ModuleRequestStatus::Open,
                        'request_count' => 1,
                        'first_requested_at' => now(),
                        'last_requested_at' => now(),
                        'last_ip' => $context->ip,
                    ]);
                    $request->license_id = $license->getKey();
                    $request->module_id = $module->getKey();
                    $request->save();

                    event(new LicenseModuleRequested($request));
                });

                return;
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }
    }

    private function purchaseUrl(License $license, Module $module): ?string
    {
        $base = $this->options->purchaseUrl();

        if ($base === null) {
            return null;
        }

        $query = http_build_query(['module' => $module->key, 'license' => $license->public_id]);

        return $base.(str_contains($base, '?') ? '&' : '?').$query;
    }
}
