<?php

namespace App\Filament\Actions\Licensing;

use App\Enums\Licensing\ActivationStatus;
use App\Models\LicenseActivation;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/** Alan adı bağı eylemleri. Bağı yalnızca ERP'nin `activate` çağrısı oluşturur; yönetici yalnız sıfırlayabilir. */
final class ActivationActions
{
    /**
     * Bağı sıfırlar (kritik izin + sudo): kayıt silinmez, `released` olur. ERP'nin sonraki denetimi
     * `domain_mismatch` alır; müşteri lisansı ERP'den yeniden etkinleştirir.
     */
    public static function release(): Action
    {
        return Action::make('release')
            ->label(__('license_panel.actions.release.label'))
            ->icon(Heroicon::OutlinedLinkSlash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('license_panel.actions.release.heading'))
            ->modalDescription(__('license_panel.actions.release.description'))
            ->authorize('release')
            ->visible(fn (LicenseActivation $record): bool => $record->status === ActivationStatus::Active)
            ->schema(fn (): array => [
                Textarea::make('release_reason')->label(__('license_panel.fields.release_reason'))->required()->maxLength(255)->rows(2),
                ...SudoMode::fields(),
            ])
            ->action(function (LicenseActivation $record, array $data): void {
                Gate::authorize('release', $record);

                if (! SudoMode::verify($data)) {
                    return;
                }

                abort_unless($record->status === ActivationStatus::Active, 403);

                $record->update([
                    'status' => ActivationStatus::Released,
                    'released_at' => now(),
                    'released_by' => auth()->id(),
                    'release_reason' => $data['release_reason'],
                ]);

                Notification::make()->success()->title(__('license_panel.actions.release.done'))->send();
            });
    }
}
