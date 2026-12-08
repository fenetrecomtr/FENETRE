<?php

namespace App\Filament\Actions\Licensing;

use App\Enums\Licensing\LicenseStatus;
use App\Models\License;
use App\Services\Licensing\ActivationService;
use App\Services\Licensing\LicenseIssuer;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Lisans durum geçişleri ve anahtar yenileme: yönetici eylemlerinin iş kuralları.
 * İptal edilmiş lisans geri alınamaz; her geçiş etkinlik günlüğüne ve bildirim hattına yazılır.
 */
final class LicenseTransitions
{
    public function __construct(
        private readonly LicenseIssuer $issuer,
        private readonly LicenseNotifier $notifier,
    ) {}

    public function suspend(License $license, string $reason): void
    {
        abort_unless($license->status === LicenseStatus::Active, 403);

        $this->changeStatus($license, LicenseStatus::Suspended, $reason);
        $this->notifier->suspended($license, $reason);
    }

    public function reactivate(License $license): void
    {
        abort_unless($license->status === LicenseStatus::Suspended, 403);

        $this->changeStatus($license, LicenseStatus::Active, null);
    }

    public function revoke(License $license, string $reason): void
    {
        abort_if($license->status === LicenseStatus::Revoked, 403);

        DB::transaction(function () use ($license, $reason): void {
            $this->changeStatus($license, LicenseStatus::Revoked, $reason);
            // İptal edilen lisans alan adlarını kilitli tutmaz; bağlar bırakılır (kayıtlar izlenebilirlik için kalır).
            app(ActivationService::class)->releaseAll($license, 'license_revoked');
        });

        $this->notifier->revoked($license, $reason);
    }

    public function extend(License $license, DateTimeInterface $expiresAt): void
    {
        abort_if($license->status === LicenseStatus::Revoked, 403);

        $license->update(['expires_at' => $expiresAt]);
        LicenseAudit::record($license, 'extended', ['expires_at' => $license->expires_at?->toIso8601String()]);
    }

    /** Yeni anahtar üretir; eski anahtar geçersiz olur, mevcut alan adı bağları korunur. */
    public function rotateKey(License $license): void
    {
        abort_if($license->status === LicenseStatus::Revoked, 403);

        DB::transaction(function () use ($license): void {
            $this->issuer->rotateKey($license);
            LicenseAudit::record($license, 'key_rotated', ['key_hint' => $license->key_hint]);
        });
    }

    private function changeStatus(License $license, LicenseStatus $status, ?string $reason): void
    {
        $license->update([
            'status' => $status,
            'status_reason' => $reason,
            'status_changed_at' => now(),
        ]);
    }
}
