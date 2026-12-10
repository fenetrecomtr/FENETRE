<?php

namespace App\Filament\Actions\Licensing;

use App\Enums\Licensing\SigningKeyStatus;
use App\Models\LicenseSigningKey;
use App\Services\Licensing\Exceptions\SigningKeyException;
use App\Services\Licensing\KeyRotation\KeyRotationException;
use App\Services\Licensing\KeyRotation\KeyRotationService;
use App\Services\Licensing\LicenseAudit;
use App\Services\Licensing\Release\ReleaseException;
use App\Services\Licensing\SigningKeyManager;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * İmza anahtarı eylemleri (yalnız Sahip). Özel anahtar hiçbir yerde gösterilmez/indirilmez; yeni anahtar üretimi
 * özel anahtarı sunucuda yazmak zorunda olduğundan panelden değil komut satırından yapılır.
 */
final class SigningKeyActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [self::downloadPublicKey(), self::activate(), self::retire()];
    }

    /** `next` anahtarı etkin yapar (rotasyonu tamamlar): eski anahtar emekli olur, paket imzaları yenilenir. */
    public static function activate(): Action
    {
        return Action::make('activate')
            ->label(__('license_panel.actions.activate_key.label'))
            ->icon(Heroicon::OutlinedBolt)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading(fn (LicenseSigningKey $record): string => __('license_panel.actions.activate_key.heading', ['kid' => $record->kid]))
            ->modalDescription(__('license_panel.actions.activate_key.description'))
            ->authorize('activate')
            ->visible(fn (LicenseSigningKey $record): bool => $record->status === SigningKeyStatus::Next)
            ->schema(fn (LicenseSigningKey $record): array => [
                Toggle::make('force')
                    ->label(trans_choice('license_panel.actions.activate_key.force', app(SigningKeyManager::class)->remainingLicenseCount($record)))
                    ->visible(app(SigningKeyManager::class)->remainingLicenseCount($record) > 0),
                Textarea::make('force_reason')
                    ->label(__('license_panel.actions.activate_key.force_reason'))
                    ->required(fn ($get): bool => (bool) $get('force'))
                    ->visible(fn ($get): bool => (bool) $get('force'))
                    ->maxLength(255)
                    ->rows(2),
                ...SudoMode::fields(),
            ])
            ->action(function (LicenseSigningKey $record, array $data): void {
                Gate::authorize('activate', $record);

                if (! SudoMode::verify($data)) {
                    return;
                }

                $force = (bool) ($data['force'] ?? false);

                self::attempt(function () use ($record, $force, $data): void {
                    app(KeyRotationService::class)->complete($record, $force);
                    LicenseAudit::record($record, 'key_activated', ['kid' => $record->kid, 'forced' => $force, 'reason' => $data['force_reason'] ?? null]);
                }, __('license_panel.actions.activate_key.done'));
            });
    }

    /** Etkin olmayan ve hiçbir lisansa bağlı olmayan anahtarı emekli eder (dosya silinmez). */
    public static function retire(): Action
    {
        return Action::make('retire')
            ->label(__('license_panel.actions.retire_key.label'))
            ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (LicenseSigningKey $record): string => __('license_panel.actions.retire_key.heading', ['kid' => $record->kid]))
            ->modalDescription(__('license_panel.actions.retire_key.description'))
            ->authorize('retire')
            ->visible(fn (LicenseSigningKey $record): bool => $record->status === SigningKeyStatus::Next)
            ->schema(fn (): array => SudoMode::fields())
            ->action(function (LicenseSigningKey $record, array $data): void {
                Gate::authorize('retire', $record);

                if (! SudoMode::verify($data)) {
                    return;
                }

                self::attempt(function () use ($record): void {
                    app(KeyRotationService::class)->retire($record);
                    LicenseAudit::record($record, 'key_retired', ['kid' => $record->kid]);
                }, __('license_panel.actions.retire_key.done'));
            });
    }

    /** Genel anahtarı `.pem` olarak indirir (ERP paketine gömülür). Özel anahtar hiçbir koşulda indirilmez. */
    public static function downloadPublicKey(): Action
    {
        return Action::make('downloadPublicKey')
            ->label(__('license_panel.actions.download_public_key'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->authorize('view')
            ->action(fn (LicenseSigningKey $record): StreamedResponse => response()->streamDownload(
                function () use ($record): void {
                    echo $record->public_key_pem;
                },
                $record->kid.'.pub.pem',
                ['Content-Type' => 'application/x-pem-file'],
            ));
    }

    /** Anahtar dizini ve dosyalarının sağlık denetimini çalıştırıp sonucu bildirir. */
    public static function healthCheck(): Action
    {
        return Action::make('healthCheck')
            ->label(__('license_panel.actions.health_check.label'))
            ->icon(Heroicon::OutlinedShieldCheck)
            ->color('gray')
            ->action(function (): void {
                $issues = app(SigningKeyManager::class)->health();

                if ($issues === []) {
                    Notification::make()->success()->title(__('license.keys.healthy'))->send();

                    return;
                }

                Notification::make()
                    ->warning()
                    ->title(__('license_panel.actions.health_check.issues'))
                    ->body(collect($issues)->map(fn (array $issue): string => ($issue['kid'] !== null ? $issue['kid'].': ' : '').__('license.keys.issues.'.$issue['code']))->implode("\n"))
                    ->persistent()
                    ->send();
            });
    }

    /** İşlemi çalıştırır; hat reddederse çevrilmiş nedeni gösterir. */
    private static function attempt(callable $operation, string $success): void
    {
        try {
            $operation();
        } catch (KeyRotationException|SigningKeyException|ReleaseException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        Notification::make()->success()->title($success)->send();
    }
}
