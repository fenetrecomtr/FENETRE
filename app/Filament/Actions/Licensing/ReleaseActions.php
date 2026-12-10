<?php

namespace App\Filament\Actions\Licensing;

use App\Enums\Licensing\ReleaseStatus;
use App\Filament\Support\PanelUser;
use App\Models\LicenseRelease;
use App\Services\Licensing\Release\OfflineReleaseSignature;
use App\Services\Licensing\Release\ReleaseApproval;
use App\Services\Licensing\Release\ReleaseException;
use App\Services\Licensing\Release\ReleasePublisher;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;

/**
 * Sürüm eylemleri: yayımlama ve geri çekme kritik izinlerdir (sudo). İş kuralları `ReleasePublisher`
 * içindedir; reddedilen işlemler çevrilmiş hata mesajıyla bildirilir.
 */
final class ReleaseActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [self::offlineSignature(), self::publish(), self::withdraw(), self::discard()];
    }

    public static function publish(): Action
    {
        return Action::make('publish')
            ->label(__('license_panel.actions.publish.label'))
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading(fn (LicenseRelease $record): string => __('license_panel.actions.publish.heading', ['version' => $record->version]))
            ->modalDescription(fn (LicenseRelease $record): string => __('license_panel.actions.publish.description', [
                'size' => Number::fileSize((int) $record->package_size),
                'sha256' => substr((string) $record->sha256, 0, 16),
            ]))
            ->authorize('publish')
            ->visible(fn (LicenseRelease $record): bool => $record->status === ReleaseStatus::Draft)
            ->schema(fn (): array => SudoMode::fields())
            ->action(function (LicenseRelease $record, array $data): void {
                Gate::authorize('publish', $record);

                // İki kişi kuralı Sahip için de geçerlidir (`Gate::before` politikayı aştığından burada da denetlenir).
                if (app(ReleaseApproval::class)->forbidsSelfApproval(PanelUser::find(), $record)) {
                    Notification::make()->danger()->title(__('license_releases.errors.self_approval'))->send();

                    return;
                }

                if (! SudoMode::verify($data)) {
                    return;
                }

                self::attempt(fn () => app(ReleasePublisher::class)->publish($record), __('license_panel.actions.publish.done'));
            });
    }

    /** Taslağa, çevrimdışı sürüm anahtarıyla atılmış imzayı ekler; yalnız panelin yapılandırılmış genel anahtarıyla doğrulananlar kabul edilir. */
    public static function offlineSignature(): Action
    {
        return Action::make('offlineSignature')
            ->label(__('license_panel.actions.offline_signature.label'))
            ->icon(Heroicon::OutlinedShieldCheck)
            ->color('gray')
            ->modalHeading(fn (LicenseRelease $record): string => __('license_panel.actions.offline_signature.heading', ['version' => $record->version]))
            ->modalDescription(fn (LicenseRelease $record): string => __('license_panel.actions.offline_signature.description', [
                'message' => OfflineReleaseSignature::message($record->version, (string) $record->sha256),
            ]))
            ->authorize('update')
            ->visible(fn (LicenseRelease $record): bool => $record->status === ReleaseStatus::Draft && ! OfflineReleaseSignature::isVerified($record))
            ->schema([
                Textarea::make('signature')->label(__('license_panel.fields.offline_signature'))->required()->maxLength(4096)->rows(4)->extraInputAttributes(['class' => 'font-mono']),
            ])
            ->action(function (LicenseRelease $record, array $data): void {
                Gate::authorize('update', $record);

                self::attempt(fn () => app(OfflineReleaseSignature::class)->attach($record, $data['signature']), __('license_panel.actions.offline_signature.done'));
            });
    }

    public static function withdraw(): Action
    {
        return Action::make('withdraw')
            ->label(__('license_panel.actions.withdraw.label'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (LicenseRelease $record): string => __('license_panel.actions.withdraw.heading', ['version' => $record->version]))
            ->modalDescription(__('license_panel.actions.withdraw.description'))
            ->authorize('withdraw')
            ->visible(fn (LicenseRelease $record): bool => $record->status === ReleaseStatus::Published)
            ->schema(fn (): array => [
                Textarea::make('withdrawn_reason')->label(__('license_panel.fields.withdrawn_reason'))->required()->maxLength(255)->rows(2),
                ...SudoMode::fields(),
            ])
            ->action(function (LicenseRelease $record, array $data): void {
                Gate::authorize('withdraw', $record);

                if (! SudoMode::verify($data)) {
                    return;
                }

                self::attempt(fn () => app(ReleasePublisher::class)->withdraw($record, $data['withdrawn_reason']), __('license_panel.actions.withdraw.done'));
            });
    }

    /** Taslak/başarısız sürümü paket dosyasıyla birlikte siler. */
    public static function discard(): Action
    {
        return Action::make('discard')
            ->label(__('license_panel.actions.discard.label'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (LicenseRelease $record): string => __('license_panel.actions.discard.heading', ['version' => $record->version]))
            ->modalDescription(__('license_panel.actions.discard.description'))
            ->authorize('delete')
            ->visible(fn (LicenseRelease $record): bool => in_array($record->status, [ReleaseStatus::Draft, ReleaseStatus::Failed], true))
            ->action(function (LicenseRelease $record): void {
                Gate::authorize('delete', $record);

                self::attempt(fn () => app(ReleasePublisher::class)->discard($record), __('license_panel.actions.discard.done'));
            });
    }

    /** İşlemi çalıştırır; hat reddederse çevrilmiş nedeni gösterir. */
    private static function attempt(callable $operation, string $success): void
    {
        try {
            $operation();
        } catch (ReleaseException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        Notification::make()->success()->title($success)->send();
    }
}
