<?php

namespace App\Filament\Resources\Ops\BackupRuns;

use App\Auth\Permission;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Ops\BackupRuns\Pages\ListBackupRuns;
use App\Jobs\Ops\VerifyBackupJob;
use App\Models\Ops\BackupRun;
use App\Models\User;
use App\Services\Ops\Backup\BackupMessages;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\BackupTrigger;
use App\Services\Ops\Backup\BackupType;
use App\Support\Security\SudoMode;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use UnitEnum;

/**
 * Sistem: yedekler (salt okunur). Kayıt oluşturma, düzenleme, silme ve DOSYA İNDİRME yoktur (sızıntı yüzeyi:
 * yedek yalnız sunucuda durur). Yazma eylemleri başlık "Şimdi Yedekle" (`backups.run`, parola doğrulamalı) ve satır
 * "Doğrula" (`backups.verify`, parola doğrulamalı ve hız sınırlı) ile sınırlıdır; ikisi de kuyrukta çalışır.
 */
class BackupRunResource extends Resource
{
    use UsesReadableRouteKey;

    /** "Doğrula" eylemi için hız sınırı anahtarı (dakikada bir). */
    private const VERIFY_RATE_KEY = 'ops-backup-verify-manual';

    protected static ?string $model = BackupRun::class;

    protected static ?string $slug = 'system/backups';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?int $navigationSort = 65;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getModelLabel(): string
    {
        return __('ops_panel.backups.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ops_panel.backups.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof BackupRun ? $record->file_name : null;
    }

    public static function canViewAny(): bool
    {
        return Gate::allows(Permission::BackupsView->value);
    }

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')->label(__('ops_panel.backups.fields.status'))->badge(),
                TextColumn::make('type')->label(__('ops_panel.backups.fields.type'))->badge(),
                TextColumn::make('trigger')->label(__('ops_panel.backups.fields.trigger'))->formatStateUsing(fn (BackupTrigger $state): string => $state->getLabel()),
                TextColumn::make('file_name')->label(__('ops_panel.backups.fields.file'))->fontFamily(FontFamily::Mono)->placeholder('—')->searchable(),
                TextColumn::make('size_bytes')->label(__('ops_panel.backups.fields.size'))->formatStateUsing(fn (?int $state): string => $state === null ? '—' : Number::fileSize($state))->sortable(),
                TextColumn::make('duration_ms')->label(__('ops_panel.backups.fields.duration'))->formatStateUsing(fn (?int $state): string => $state === null ? '—' : number_format($state / 1000, 1).' s')->sortable(),
                IconColumn::make('is_encrypted')->label(__('ops_panel.backups.fields.encrypted'))->boolean()->trueIcon(Heroicon::OutlinedLockClosed)->falseIcon(Heroicon::OutlinedLockOpen),
                TextColumn::make('sha256')->label(__('ops_panel.backups.fields.sha256'))->fontFamily(FontFamily::Mono)->limit(12)->copyable()->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('verified_at')->label(__('ops_panel.backups.fields.verified_at'))->dateTime()->since()->placeholder(__('ops_panel.backups.not_verified'))->sortable(),
                TextColumn::make('started_at')->label(__('ops_panel.backups.fields.started_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('started_at', 'desc')
            ->filters([
                SelectFilter::make('type')->label(__('ops_panel.backups.fields.type'))
                    ->options(collect(BackupType::cases())->mapWithKeys(fn (BackupType $type): array => [$type->value => $type->getLabel()])->all()),
                SelectFilter::make('status')->label(__('ops_panel.backups.fields.status'))
                    ->options(collect(BackupStatus::cases())->mapWithKeys(fn (BackupStatus $status): array => [$status->value => $status->getLabel()])->all()),
                Filter::make('started_at')
                    ->label(__('ops_panel.backups.fields.started_at'))
                    ->schema([
                        DatePicker::make('from')->label(__('ops_panel.backups.filters.from')),
                        DatePicker::make('until')->label(__('ops_panel.backups.filters.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $date): Builder => $q->whereDate('started_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, string $date): Builder => $q->whereDate('started_at', '<=', $date))),
            ])
            ->recordActions([self::detailsAction(), self::verifyAction()]);
    }

    /** Kayıt ayrıntısı: doğrulama kontrolleri, uyuşmazlıklar ve hata nedeni (yol/sır içermez). */
    public static function detailsAction(): Action
    {
        return Action::make('details')
            ->label(__('ops_panel.backups.actions.details'))
            ->icon(Heroicon::OutlinedEye)
            ->modalHeading(fn (BackupRun $record): string => (string) ($record->file_name ?? $record->public_id))
            ->modalContent(fn (BackupRun $record): HtmlString => new HtmlString(self::detailsHtml($record)))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('ops_panel.backups.actions.close'));
    }

    /** Yedeği boş bir doğrulama veritabanına geri yükleyerek sınar. */
    public static function verifyAction(): Action
    {
        return Action::make('verify')
            ->label(__('ops_panel.backups.actions.verify'))
            ->icon(Heroicon::OutlinedShieldCheck)
            ->visible(fn (BackupRun $record): bool => $record->hasFile() && Gate::allows(Permission::BackupsVerify->value))
            ->modalDescription(__('ops_panel.backups.verify.description'))
            ->schema(SudoMode::fields())
            ->action(function (BackupRun $record, array $data): void {
                Gate::authorize(Permission::BackupsVerify->value);

                if (! SudoMode::verify($data)) {
                    return;
                }

                // Doğrulama veritabanı yeniden kurar: art arda istek verilemez (dakikada bir).
                if (RateLimiter::tooManyAttempts(self::VERIFY_RATE_KEY, 1)) {
                    Notification::make()->warning()->title(__('ops_panel.backups.verify.throttled', ['seconds' => RateLimiter::availableIn(self::VERIFY_RATE_KEY)]))->send();

                    return;
                }

                RateLimiter::hit(self::VERIFY_RATE_KEY, 60);

                $actor = auth()->user();

                VerifyBackupJob::dispatch($record->getKey(), $actor instanceof User ? $actor->getKey() : null);

                Notification::make()->success()->title(__('ops_panel.backups.verify.queued'))->send();
            });
    }

    /** Ayrıntı penceresinin gövdesi (değerler kaçışlanır; yol veya sır içermez). */
    public static function detailsHtml(BackupRun $record): string
    {
        $rows = [
            [__('ops_panel.backups.fields.status'), $record->status->getLabel()],
            [__('ops_panel.backups.fields.type'), $record->type->getLabel()],
            [__('ops_panel.backups.fields.trigger'), $record->trigger->getLabel()],
            [__('ops_panel.backups.fields.tables'), $record->tables_count === null ? '—' : (string) $record->tables_count],
            [__('ops_panel.backups.fields.app_version'), $record->app_version ?? '—'],
            [__('ops_panel.backups.fields.sha256'), $record->sha256 ?? '—'],
        ];

        if ($record->error_message !== null) {
            $rows[] = [__('ops_panel.backups.fields.error'), BackupMessages::reason($record)];
        }

        foreach ((array) ($record->verify_summary['checks'] ?? []) as $check => $passed) {
            $rows[] = [__('ops_panel.backups.checks.'.$check), $passed ? __('ops_panel.backups.check_passed') : __('ops_panel.backups.check_failed')];
        }

        foreach ((array) ($record->verify_summary['mismatches'] ?? []) as $mismatch) {
            $rows[] = [__('ops_panel.backups.fields.mismatch'), (string) $mismatch];
        }

        $html = '';

        foreach ($rows as [$label, $value]) {
            $html .= '<tr><th class="py-1 pe-4 text-start font-medium text-gray-500">'.e($label).'</th><td class="py-1 font-mono break-all">'.e($value).'</td></tr>';
        }

        return '<table class="text-sm"><tbody>'.$html.'</tbody></table>';
    }

    public static function getPages(): array
    {
        return ['index' => ListBackupRuns::route('/')];
    }
}
