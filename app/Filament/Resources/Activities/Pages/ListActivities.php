<?php

namespace App\Filament\Resources\Activities\Pages;

use App\Auth\Permission;
use App\Filament\Exports\ActivityExporter;
use App\Filament\Resources\Activities\ActivityResource;
use App\Support\Security\SecurityLog;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/**
 * Etkinlik günlüğü listesi. Dışa aktarma kritik eylemdir: parola doğrulaması (sudo) açılmadan dışa aktarma
 * düğmesi görünmez, sunucuda da `before` kancası pencereyi doğrular. Dışa aktarma kendisi güvenlik günlüğüne yazılır.
 */
class ListActivities extends ListRecords
{
    protected static string $resource = ActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unlockExport')
                ->label(__('activity.actions.unlock_export'))
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('gray')
                ->visible(fn (): bool => Gate::allows(Permission::ActivityLogExport->value) && ! SudoMode::isActive())
                ->modalHeading(__('activity.actions.unlock_export'))
                ->modalDescription(__('activity.actions.unlock_export_description'))
                ->schema(fn (): array => SudoMode::fields())
                ->action(function (array $data): void {
                    abort_unless(Gate::allows(Permission::ActivityLogExport->value), 403);

                    SudoMode::verify($data);
                }),
            ExportAction::make()
                ->label(__('activity.actions.export'))
                ->exporter(ActivityExporter::class)
                ->formats([ExportFormat::Csv])
                ->authorize(Permission::ActivityLogExport)
                ->visible(fn (): bool => SudoMode::isActive())
                ->before(function (): void {
                    SudoMode::require();

                    SecurityLog::security('activity_exported');
                }),
        ];
    }
}
