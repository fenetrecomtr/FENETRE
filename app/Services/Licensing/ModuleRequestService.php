<?php

namespace App\Services\Licensing;

use App\Enums\Billing\GrantSource;
use App\Enums\Licensing\ModuleGrantEffect;
use App\Enums\Licensing\ModuleRequestStatus;
use App\Models\License;
use App\Models\LicenseModule;
use App\Models\LicenseModuleRequest;
use App\Models\Module;
use App\Services\Licensing\Events\LicenseModuleRequested;
use DateTimeInterface;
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
        private readonly LicenseNotifier $notifier,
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

    /**
     * Elle onaylanan satın alma: lisansa modül verilir, talep tek işlemde kapanır ve etkinlik günlüğüne yazılır; müşteriye
     * bildirim gider. Yetki ve parola doğrulaması çağıranın işidir. Yansıma ERP'nin bir sonraki denetiminde olur.
     */
    public function grant(LicenseModuleRequest $request, ?string $note, DateTimeInterface|string|null $expiresAt, bool $overrodeDeny): void
    {
        DB::transaction(function () use ($request, $note, $expiresAt, $overrodeDeny): void {
            $grant = LicenseModule::query()->firstOrNew(['license_id' => $request->license_id, 'module_id' => $request->module_id]);
            $grant->fill([
                'effect' => ModuleGrantEffect::Grant,
                'source' => GrantSource::Manual,
                'reason' => $note,
                'starts_at' => null,
                'expires_at' => $expiresAt,
            ])->save();

            $this->markHandled($request, ModuleRequestStatus::Granted, $note);
            LicenseAudit::record($request->license, 'module_granted', [
                'module_id' => $request->module_id,
                'reason' => $note,
                'overrode_deny' => $overrodeDeny,
            ]);
        });

        $this->notifier->moduleGranted($request->license, $request->module);
    }

    /** Talebi işlenmiş olarak işaretler: durum, işleyen kullanıcı, zaman ve not. */
    public function markHandled(LicenseModuleRequest $request, ModuleRequestStatus $status, ?string $note): void
    {
        $request->forceFill([
            'status' => $status,
            'handled_by' => auth()->id(),
            'handled_at' => now(),
            'handling_note' => $note,
        ])->save();
    }
}
