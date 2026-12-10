<?php

namespace App\Filament\Resources\Ops\BackupRuns\Pages;

use App\Auth\Permission;
use App\Filament\Resources\Ops\BackupRuns\BackupRunResource;
use App\Jobs\Ops\RunBackupJob;
use App\Models\User;
use App\Services\Ops\Backup\BackupType;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

class ListBackupRuns extends ListRecords
{
    protected static string $resource = BackupRunResource::class;

    /** "Şimdi Yedekle" bekleme süresi (saniye): üst üste yedek, hem diski hem veritabanını yorar. */
    private const COOLDOWN_SECONDS = 600;

    private const RATE_KEY = 'ops-backup-manual';

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('runBackup')
                ->label(__('ops_panel.backups.actions.run'))
                ->icon(Heroicon::OutlinedPlay)
                ->visible(fn (): bool => Gate::allows(Permission::BackupsRun->value))
                ->modalHeading(__('ops_panel.backups.run.heading'))
                ->modalDescription(__('ops_panel.backups.run.description', ['minutes' => self::COOLDOWN_SECONDS / 60]))
                ->schema([
                    Select::make('scope')
                        ->label(__('ops_panel.backups.run.scope'))
                        ->options([
                            'database' => BackupType::Database->getLabel(),
                            'files' => BackupType::Files->getLabel(),
                            'full' => __('ops_panel.backups.types.full'),
                        ])
                        ->default('database')
                        ->required()
                        ->native(false),
                    ...SudoMode::fields(),
                ])
                ->action(fn (array $data) => $this->runBackup($data)),
        ];
    }

    /**
     * Elle yedek: yetki, parola doğrulaması (sudo) ve 10 dakikalık bekleme süresi sunucuda uygulanır. Yedek istek
     * içinde ALINMAZ (FPM'de süreç işlevleri kapalı, istek zaman aşımı kısa); kuyruğa bir iş bırakılır ve sonuç
     * isteyen yöneticiye bildirim olarak gelir.
     *
     * @param  array<string, mixed>  $data
     */
    private function runBackup(array $data): void
    {
        Gate::authorize(Permission::BackupsRun->value);

        if (! SudoMode::verify($data)) {
            return;
        }

        if (RateLimiter::tooManyAttempts(self::RATE_KEY, 1)) {
            Notification::make()->warning()->title(__('ops_panel.backups.run.throttled', ['minutes' => (int) ceil(RateLimiter::availableIn(self::RATE_KEY) / 60)]))->send();

            return;
        }

        RateLimiter::hit(self::RATE_KEY, self::COOLDOWN_SECONDS);

        $actor = auth()->user();

        RunBackupJob::dispatch((string) $data['scope'], $actor instanceof User ? $actor->getKey() : null);

        Notification::make()->success()->title(__('ops_panel.backups.run.queued'))->send();
    }
}
