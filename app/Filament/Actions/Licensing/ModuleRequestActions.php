<?php

namespace App\Filament\Actions\Licensing;

use App\Enums\Billing\GrantSource;
use App\Enums\Licensing\ModuleGrantEffect;
use App\Enums\Licensing\ModuleRequestStatus;
use App\Models\LicenseModule;
use App\Models\LicenseModuleRequest;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Modül talebi eylemleri. "Modülü Tanımla", elle onaylanan satın almadır: lisansa modül verilir ve talep
 * tek işlemde kapanır; yansıma ERP'nin bir sonraki denetiminde olur. Ödeme akışı faturalama alanındadır.
 */
final class ModuleRequestActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [self::startProgress(), self::grant(), self::decline(), self::cancel()];
    }

    public static function startProgress(): Action
    {
        return Action::make('startProgress')
            ->label(__('license_panel.actions.start_progress.label'))
            ->icon(Heroicon::OutlinedPlay)
            ->authorize('update')
            ->visible(fn (LicenseModuleRequest $record): bool => $record->status === ModuleRequestStatus::Open)
            ->action(function (LicenseModuleRequest $record): void {
                Gate::authorize('update', $record);
                self::markHandled($record, ModuleRequestStatus::InProgress, null);
                Notification::make()->success()->title(__('license_panel.actions.start_progress.done'))->send();
            });
    }

    public static function grant(): Action
    {
        return Action::make('grant')
            ->label(__('license_panel.actions.grant.label'))
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading(__('license_panel.actions.grant.heading'))
            ->modalDescription(__('license_panel.actions.grant.description'))
            ->authorize('update')
            ->visible(fn (LicenseModuleRequest $record): bool => $record->isOpen() && Gate::allows('update', $record->license))
            ->schema(fn (LicenseModuleRequest $record): array => [
                Toggle::make('override_deny')
                    ->label(__('license_panel.actions.grant.override_deny'))
                    ->helperText(__('license_panel.actions.grant.override_deny_hint'))
                    ->accepted()
                    ->visible(fn (): bool => self::hasDenyRule($record)),
                DateTimePicker::make('expires_at')
                    ->label(__('license_panel.fields.expires_at'))
                    ->helperText(__('license_panel.help.grant_expires_at'))
                    ->seconds(false)
                    ->native(false)
                    ->after('now'),
                Textarea::make('handling_note')->label(__('license_panel.fields.handling_note'))->required()->maxLength(2000)->rows(2),
                ...SudoMode::fields(),
            ])
            ->action(function (LicenseModuleRequest $record, array $data): void {
                Gate::authorize('update', $record);
                // Modül vermek lisansı değiştirmektir: talep yetkisi yetmez, lisans düzenleme yetkisi de gerekir
                // (yetkisiz kullanıcı ödemesiz modül açamaz; iptal edilmiş lisansta politika reddeder).
                Gate::authorize('update', $record->license);
                abort_unless($record->isOpen(), 403);

                if (self::hasDenyRule($record) && empty($data['override_deny'])) {
                    Notification::make()->danger()->title(__('license_panel.actions.grant.deny_blocks'))->send();

                    return;
                }

                if (! SudoMode::verify($data)) {
                    return;
                }

                DB::transaction(function () use ($record, $data): void {
                    $grant = LicenseModule::query()->firstOrNew(['license_id' => $record->license_id, 'module_id' => $record->module_id]);
                    $grant->fill([
                        'effect' => ModuleGrantEffect::Grant,
                        'source' => GrantSource::Manual,
                        'reason' => $data['handling_note'] ?? null,
                        'starts_at' => null,
                        'expires_at' => $data['expires_at'] ?? null,
                    ])->save();

                    self::markHandled($record, ModuleRequestStatus::Granted, $data['handling_note'] ?? null);
                    LicenseAudit::record($record->license, 'module_granted', [
                        'module_id' => $record->module_id,
                        'reason' => $data['handling_note'] ?? null,
                        'overrode_deny' => self::hasDenyRule($record),
                    ]);
                });

                app(LicenseNotifier::class)->moduleGranted($record->license, $record->module);
                Notification::make()->success()->title(__('license_panel.actions.grant.done'))->body(__('license_panel.actions.grant.next_check'))->send();
            });
    }

    public static function decline(): Action
    {
        return Action::make('decline')
            ->label(__('license_panel.actions.decline.label'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('license_panel.actions.decline.heading'))
            ->authorize('update')
            ->visible(fn (LicenseModuleRequest $record): bool => $record->isOpen())
            ->schema([
                Textarea::make('handling_note')->label(__('license_panel.fields.handling_note'))->required()->maxLength(2000)->rows(2),
            ])
            ->action(function (LicenseModuleRequest $record, array $data): void {
                Gate::authorize('update', $record);
                abort_unless($record->isOpen(), 403);
                self::markHandled($record, ModuleRequestStatus::Declined, $data['handling_note']);
                Notification::make()->success()->title(__('license_panel.actions.decline.done'))->send();
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancelRequest')
            ->label(__('license_panel.actions.cancel_request.label'))
            ->icon(Heroicon::OutlinedMinusCircle)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(__('license_panel.actions.cancel_request.heading'))
            ->authorize('update')
            ->visible(fn (LicenseModuleRequest $record): bool => $record->isOpen())
            ->action(function (LicenseModuleRequest $record): void {
                Gate::authorize('update', $record);
                abort_unless($record->isOpen(), 403);
                self::markHandled($record, ModuleRequestStatus::Cancelled, null);
                Notification::make()->success()->title(__('license_panel.actions.cancel_request.done'))->send();
            });
    }

    /** Toplu "İşleme Al": yalnızca açık talepler ve yalnızca yetkili kayıtlar. */
    public static function bulkStartProgress(): BulkAction
    {
        return BulkAction::make('bulkStartProgress')
            ->label(__('license_panel.actions.start_progress.bulk'))
            ->icon(Heroicon::OutlinedPlay)
            ->authorizeIndividualRecords('update')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                $count = 0;

                foreach ($records as $record) {
                    if ($record instanceof LicenseModuleRequest && $record->status === ModuleRequestStatus::Open && Gate::allows('update', $record)) {
                        self::markHandled($record, ModuleRequestStatus::InProgress, null);
                        $count++;
                    }
                }

                Notification::make()->success()->title(__('license_panel.actions.start_progress.bulk_done', ['count' => $count]))->send();
            });
    }

    /** Toplu reddetme: gerekçe zorunludur; yalnızca açık talepler. */
    public static function bulkDecline(): BulkAction
    {
        return BulkAction::make('bulkDecline')
            ->label(__('license_panel.actions.decline.bulk'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->authorizeIndividualRecords('update')
            ->deselectRecordsAfterCompletion()
            ->schema([
                Textarea::make('handling_note')->label(__('license_panel.fields.handling_note'))->required()->maxLength(2000)->rows(2),
            ])
            ->action(function (Collection $records, array $data): void {
                $count = 0;

                foreach ($records as $record) {
                    if ($record instanceof LicenseModuleRequest && $record->isOpen() && Gate::allows('update', $record)) {
                        self::markHandled($record, ModuleRequestStatus::Declined, $data['handling_note']);
                        $count++;
                    }
                }

                Notification::make()->success()->title(__('license_panel.actions.decline.bulk_done', ['count' => $count]))->send();
            });
    }

    /** Aynı (lisans, modül) çiftinde yöneticinin koyduğu bir `deny` kuralı var mı? */
    private static function hasDenyRule(LicenseModuleRequest $record): bool
    {
        return LicenseModule::query()
            ->where('license_id', $record->license_id)
            ->where('module_id', $record->module_id)
            ->where('effect', ModuleGrantEffect::Deny)
            ->exists();
    }

    private static function markHandled(LicenseModuleRequest $record, ModuleRequestStatus $status, ?string $note): void
    {
        $record->forceFill([
            'status' => $status,
            'handled_by' => auth()->id(),
            'handled_at' => now(),
            'handling_note' => $note,
        ])->save();
    }
}
