<?php

namespace App\Console\Commands\Licensing;

use App\Services\Licensing\KeyRotation\KeyRotationService;
use Illuminate\Console\Command;

/** İmza anahtarlarının durumunu, geçiş pencerelerini ve rotasyon ilerlemesini (kalan lisans sayısı) listeler. */
final class KeysStatusCommand extends Command
{
    protected $signature = 'licensing:keys:status';

    protected $description = 'İmza anahtarlarının durumunu ve rotasyon ilerlemesini listeler';

    public function handle(KeyRotationService $rotation): int
    {
        $rows = $rotation->overview()->map(fn (array $row): array => [
            $row['key']->kid,
            $row['key']->status->getLabel(),
            $row['trusted'] ? __('license_releases.commands.yes') : __('license_releases.commands.no'),
            $row['key']->min_client_version ?? '-',
            $row['transition_ends_at']?->toDateTimeString() ?? '-',
            $row['remaining_licenses'] ?? '-',
            $row['idle_licenses'] ?? '-',
        ])->all();

        $this->table([
            __('license_releases.commands.columns.kid'),
            __('license_releases.commands.columns.status'),
            __('license_releases.commands.columns.trusted'),
            __('license_releases.commands.columns.min_client_version'),
            __('license_releases.commands.columns.transition_ends_at'),
            __('license_releases.commands.columns.remaining'),
            __('license_releases.commands.columns.idle'),
        ], $rows);

        return self::SUCCESS;
    }
}
