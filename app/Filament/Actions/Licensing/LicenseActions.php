<?php

namespace App\Filament\Actions\Licensing;

use App\Enums\Licensing\LicenseStatus;
use App\Models\License;
use App\Services\Licensing\LicenseAudit;
use App\Services\Licensing\LicenseTransitions;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Lisans kaydı eylemleri (tablo satırı ve kayıt sayfası için ortak). Eylemler ince katmandır: iş kuralları
 * `LicenseTransitions` içindedir. Her eylem iki kez korunur: arayüzde `visible()` (izin + kayıt durumu),
 * gövdede `Gate::authorize` (+ kritik eylemlerde sudo doğrulaması); gizli bir eylemin doğrudan çağrılması da reddedilir.
 */
final class LicenseActions
{
    /** Anahtarın "Göster" modalında açık kalma süresi (saniye). */
    private const REVEAL_WINDOW_SECONDS = 30;

    /** Oturumda, anahtarı görüntülenen lisansların zaman damgalarını tutan anahtar. */
    private const REVEAL_SESSION_KEY = 'license_key_revealed';

    /** @return list<Action> */
    public static function all(): array
    {
        return [
            self::reveal(),
            self::suspend(),
            self::reactivate(),
            self::extend(),
            self::rotateKey(),
            self::revoke(),
        ];
    }

    /**
     * Anahtarı gösterir: kritik izin + parola yeniden doğrulaması. Anahtar yalnızca bu modalda, doğrulamadan
     * sonra kısa süre görünür; sayfaya, tabloya ve bildirime yazılmaz. Her gösterim etkinlik günlüğüne işlenir.
     */
    public static function reveal(): Action
    {
        return Action::make('revealKey')
            ->label(__('license_panel.actions.reveal.label'))
            ->icon(Heroicon::OutlinedEye)
            ->modalHeading(__('license_panel.actions.reveal.heading'))
            ->modalDescription(__('license_panel.actions.reveal.description'))
            ->modalSubmitActionLabel(__('license_panel.actions.reveal.submit'))
            ->modalCancelActionLabel(__('license_panel.actions.close'))
            ->authorize('revealKey')
            ->schema(fn (License $record): array => [
                // Görünürlük her çizimde yeniden hesaplanır: doğrulamadan sonra parola alanı gider, anahtar gelir.
                TextEntry::make('revealed_key')
                    ->label(__('license_panel.fields.key'))
                    ->state(fn (): string => $record->key)
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage(__('license_panel.actions.reveal.copied'))
                    ->extraAttributes(['class' => 'break-all'])
                    ->visible(fn (): bool => self::isRevealed($record)),
                Group::make(SudoMode::fields())->visible(fn (): bool => ! self::isRevealed($record)),
            ])
            ->modalSubmitAction(fn (Action $action, License $record): Action|false => self::isRevealed($record) ? false : $action)
            ->action(function (License $record, array $data, Action $action): void {
                Gate::authorize('revealKey', $record);

                if (! SudoMode::verify($data)) {
                    $action->halt();

                    return;
                }

                LicenseAudit::record($record, 'key_revealed', ['key_hint' => $record->key_hint]);
                session()->put(self::REVEAL_SESSION_KEY.'.'.$record->public_id, now()->timestamp);

                // Modal açık kalır ve yeniden çizilirken anahtarı gösterir.
                $action->halt();
            });
    }

    public static function suspend(): Action
    {
        return Action::make('suspend')
            ->label(__('license_panel.actions.suspend.label'))
            ->icon(Heroicon::OutlinedPauseCircle)
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading(__('license_panel.actions.suspend.heading'))
            ->modalDescription(__('license_panel.actions.suspend.description'))
            ->authorize('suspend')
            ->visible(fn (License $record): bool => $record->status === LicenseStatus::Active)
            ->schema([
                Textarea::make('status_reason')->label(__('license_panel.fields.status_reason'))->required()->maxLength(255)->rows(2),
            ])
            ->action(function (License $record, array $data): void {
                Gate::authorize('suspend', $record);
                app(LicenseTransitions::class)->suspend($record, $data['status_reason']);
                Notification::make()->success()->title(__('license_panel.actions.suspend.done'))->send();
            });
    }

    public static function reactivate(): Action
    {
        return Action::make('reactivate')
            ->label(__('license_panel.actions.reactivate.label'))
            ->icon(Heroicon::OutlinedPlayCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading(__('license_panel.actions.reactivate.heading'))
            ->modalDescription(__('license_panel.actions.reactivate.description'))
            ->authorize('update')
            ->visible(fn (License $record): bool => $record->status === LicenseStatus::Suspended)
            ->action(function (License $record): void {
                Gate::authorize('update', $record);
                app(LicenseTransitions::class)->reactivate($record);
                Notification::make()->success()->title(__('license_panel.actions.reactivate.done'))->send();
            });
    }

    public static function extend(): Action
    {
        return Action::make('extend')
            ->label(__('license_panel.actions.extend.label'))
            ->icon(Heroicon::OutlinedCalendarDays)
            ->modalHeading(__('license_panel.actions.extend.heading'))
            ->authorize('update')
            ->visible(fn (License $record): bool => $record->status !== LicenseStatus::Revoked)
            ->schema([
                DateTimePicker::make('expires_at')
                    ->label(__('license_panel.fields.expires_at'))
                    ->required()
                    ->seconds(false)
                    ->native(false)
                    ->after('now'),
            ])
            ->action(function (License $record, array $data): void {
                Gate::authorize('update', $record);
                app(LicenseTransitions::class)->extend($record, Carbon::parse($data['expires_at']));
                Notification::make()->success()->title(__('license_panel.actions.extend.done'))->send();
            });
    }

    /** Anahtarı yeniler: eski anahtar ERP tarafında geçersiz olur (modal bunu açıkça yazar). */
    public static function rotateKey(): Action
    {
        return Action::make('rotateKey')
            ->label(__('license_panel.actions.rotate_key.label'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading(__('license_panel.actions.rotate_key.heading'))
            ->modalDescription(__('license_panel.actions.rotate_key.description'))
            ->authorize('rotateKey')
            ->visible(fn (License $record): bool => $record->status !== LicenseStatus::Revoked)
            ->schema(fn (): array => SudoMode::fields())
            ->action(function (License $record, array $data): void {
                Gate::authorize('rotateKey', $record);

                if (! SudoMode::verify($data)) {
                    return;
                }

                app(LicenseTransitions::class)->rotateKey($record);
                Notification::make()->success()->title(__('license_panel.actions.rotate_key.done'))->send();
            });
    }

    /** Kalıcı iptal: anahtar ipucunu yazdırarak onay alınır; geri alınamaz. */
    public static function revoke(): Action
    {
        return Action::make('revoke')
            ->label(__('license_panel.actions.revoke.label'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('license_panel.actions.revoke.heading'))
            ->modalDescription(__('license_panel.actions.revoke.description'))
            ->authorize('revoke')
            ->visible(fn (License $record): bool => $record->status !== LicenseStatus::Revoked)
            ->schema(fn (License $record): array => [
                TextInput::make('confirm')
                    ->label(__('license_panel.actions.revoke.confirm', ['hint' => $record->key_hint]))
                    ->required()
                    ->in([$record->key_hint])
                    ->validationMessages(['in' => __('license_panel.actions.revoke.confirm_mismatch')])
                    ->extraInputAttributes(['class' => 'font-mono']),
                Textarea::make('status_reason')->label(__('license_panel.fields.status_reason'))->required()->maxLength(255)->rows(2),
                ...SudoMode::fields(),
            ])
            ->action(function (License $record, array $data): void {
                Gate::authorize('revoke', $record);

                if (! SudoMode::verify($data)) {
                    return;
                }

                app(LicenseTransitions::class)->revoke($record, $data['status_reason']);
                Notification::make()->success()->title(__('license_panel.actions.revoke.done'))->send();
            });
    }

    /** Toplu askıya alma: her kayıt ayrıca yetkilendirilir ve yalnızca etkin lisanslara uygulanır. */
    public static function bulkSuspend(): BulkAction
    {
        return BulkAction::make('bulkSuspend')
            ->label(__('license_panel.actions.suspend.bulk'))
            ->icon(Heroicon::OutlinedPauseCircle)
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription(__('license_panel.actions.suspend.description'))
            ->authorizeIndividualRecords('suspend')
            ->deselectRecordsAfterCompletion()
            ->schema([
                Textarea::make('status_reason')->label(__('license_panel.fields.status_reason'))->required()->maxLength(255)->rows(2),
            ])
            ->action(function (Collection $records, array $data): void {
                $suspended = 0;

                foreach ($records as $record) {
                    // Yalnız etkin lisanslar askıya alınır: karışık seçimde diğerleri atlanır, işlem yarıda kesilmez.
                    if ($record instanceof License && $record->status === LicenseStatus::Active && Gate::allows('suspend', $record)) {
                        app(LicenseTransitions::class)->suspend($record, $data['status_reason']);
                        $suspended++;
                    }
                }

                Notification::make()->success()->title(trans_choice('license_panel.actions.suspend.bulk_done', $suspended))->send();
            });
    }

    private static function isRevealed(License $record): bool
    {
        $revealedAt = session(self::REVEAL_SESSION_KEY.'.'.$record->public_id);

        return is_int($revealedAt)
            && SudoMode::isActive()
            && now()->getTimestamp() - $revealedAt < self::REVEAL_WINDOW_SECONDS;
    }
}
