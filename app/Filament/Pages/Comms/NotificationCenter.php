<?php

namespace App\Filament\Pages\Comms;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Enums\Comms\NotificationCategory;
use App\Enums\Comms\NotificationSeverity;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * Bildirim Merkezi: oturumdaki kullanıcının panel içi bildirimlerinin tam sayfa görünümü (Filament zilinin tamamlayıcısı).
 * Liste YALNIZ kendi bildirimlerini gösterir (sorgu kullanıcıya bağlıdır; toplu eylemler de aynı sorgudan geçer).
 * Okundu işaretleme ve arşivleme veriyi silmez; arşivlenen bildirim varsayılan görünümden çıkar. Canlı: yeni bildirim
 * geldiğinde (Reverb) sayfa kendini yeniler, bağlantı yoksa 30 sn'lik yoklama devreder.
 */
class NotificationCenter extends Page implements HasTable
{
    use AuthorizesByPermission, InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBell;

    protected static ?int $navigationSort = 50;

    protected static ?string $slug = 'comms/notification-center';

    protected string $view = 'filament.comms.notification-center';

    protected static function requiredPermission(): Permission
    {
        return Permission::NotificationCenterView;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.communications');
    }

    public static function getNavigationLabel(): string
    {
        return __('comms_panel.center.navigation');
    }

    public function getTitle(): string|Htmlable
    {
        return __('comms_panel.center.title');
    }

    /** Canlı yayın kanalı adı (yalnız oturumdaki kullanıcının özel kanalı). */
    public function broadcastChannel(): string
    {
        return 'App.Models.User.'.auth()->id();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->ownNotifications())
            ->poll('30s')
            ->columns([
                IconColumn::make('unread')->label(__('comms_panel.center.fields.status'))
                    ->state(fn (DatabaseNotification $record): bool => $record->read_at === null)
                    ->boolean()
                    ->trueIcon(Heroicon::Bell)
                    ->trueColor('primary')
                    ->falseIcon(Heroicon::OutlinedBell)
                    ->falseColor('gray')
                    ->tooltip(fn (DatabaseNotification $record): string => $record->read_at === null ? __('comms_panel.center.unread') : __('comms_panel.center.read')),
                TextColumn::make('title')->label(__('comms_panel.center.fields.title'))
                    ->state(fn (DatabaseNotification $record): string => (string) Arr::get($record->data, 'title'))
                    ->description(fn (DatabaseNotification $record): ?string => filled($body = Arr::get($record->data, 'body')) ? mb_strimwidth(strip_tags((string) $body), 0, 160, '…') : null)
                    ->weight(fn (DatabaseNotification $record): ?string => $record->read_at === null ? 'bold' : null)
                    ->wrap(),
                TextColumn::make('category')->label(__('comms_panel.center.fields.category'))
                    ->state(fn (DatabaseNotification $record): ?string => Arr::get($record->data, 'viewData.category'))
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): string => $state !== null && NotificationCategory::tryFrom($state) !== null ? NotificationCategory::from($state)->label() : '—'),
                TextColumn::make('severity')->label(__('comms_panel.center.fields.severity'))
                    ->state(fn (DatabaseNotification $record): ?string => Arr::get($record->data, 'viewData.severity'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state !== null && NotificationSeverity::tryFrom($state) !== null ? __('comms.severities.'.$state) : '—')
                    ->color(fn (?string $state): string => match ($state) {
                        NotificationSeverity::Critical->value => 'danger',
                        NotificationSeverity::Warning->value => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label(__('comms_panel.center.fields.created_at'))->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('state')
                    ->label(__('comms_panel.center.fields.status'))
                    ->options([
                        'inbox' => __('comms_panel.center.filters.inbox'),
                        'unread' => __('comms_panel.center.filters.unread'),
                        'archived' => __('comms_panel.center.filters.archived'),
                        'all' => __('comms_panel.center.filters.all'),
                    ])
                    ->default('inbox')
                    ->selectablePlaceholder(false)
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? 'inbox') {
                        'unread' => $query->whereNull('read_at')->whereNull('archived_at'),
                        'archived' => $query->whereNotNull('archived_at'),
                        'all' => $query,
                        default => $query->whereNull('archived_at'),
                    }),
                SelectFilter::make('category')
                    ->label(__('comms_panel.center.fields.category'))
                    ->options(collect(NotificationCategory::cases())->mapWithKeys(fn (NotificationCategory $category): array => [$category->value => $category->label()])->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null) ? $query->where('data->viewData->category', $data['value']) : $query),
                SelectFilter::make('severity')
                    ->label(__('comms_panel.center.fields.severity'))
                    ->options(collect(NotificationSeverity::cases())->mapWithKeys(fn (NotificationSeverity $severity): array => [$severity->value => __('comms.severities.'.$severity->value)])->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null) ? $query->where('data->viewData->severity', $data['value']) : $query),
            ])
            ->recordActions([
                Action::make('open')
                    ->label(fn (DatabaseNotification $record): string => (string) (Arr::get($record->data, 'actions.0.label') ?: __('comms_panel.center.actions.open')))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->visible(fn (DatabaseNotification $record): bool => $this->actionUrl($record) !== null)
                    ->url(fn (DatabaseNotification $record): ?string => $this->actionUrl($record)),
                Action::make('toggleRead')
                    ->label(fn (DatabaseNotification $record): string => $record->read_at === null ? __('comms_panel.center.actions.mark_read') : __('comms_panel.center.actions.mark_unread'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->action(fn (DatabaseNotification $record) => $record->read_at === null ? $record->markAsRead() : $record->markAsUnread()),
                Action::make('toggleArchive')
                    ->label(fn (DatabaseNotification $record): string => $record->archived_at === null ? __('comms_panel.center.actions.archive') : __('comms_panel.center.actions.unarchive'))
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->action(fn (DatabaseNotification $record) => $this->setArchived(collect([$record]), $record->archived_at === null)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markRead')
                        ->label(__('comms_panel.center.actions.mark_read'))
                        ->icon(Heroicon::OutlinedCheck)
                        ->action(fn (Collection $records) => $records->each(fn (DatabaseNotification $record) => $record->markAsRead()))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('archive')
                        ->label(__('comms_panel.center.actions.archive'))
                        ->icon(Heroicon::OutlinedArchiveBox)
                        ->action(fn (Collection $records) => $this->setArchived($records, true))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('delete')
                        ->label(__('comms_panel.center.actions.delete'))
                        ->icon(Heroicon::OutlinedTrash)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each(fn (DatabaseNotification $record) => $record->delete()))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->emptyStateHeading(__('comms_panel.center.empty'))
            ->emptyStateIcon(Heroicon::OutlinedBellSlash);
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('markAllRead')
                ->label(__('comms_panel.center.actions.mark_all_read'))
                ->icon(Heroicon::OutlinedCheckCircle)
                ->action(function (): void {
                    $this->ownNotifications()->whereNull('read_at')->update(['read_at' => now()]);

                    Notification::make()->success()->title(__('comms_panel.center.all_read'))->send();
                }),
        ];
    }

    /**
     * Yalnız oturumdaki kullanıcının bildirimleri; tablo, eylemler ve toplu işlemler hep bu sorgudan geçer.
     *
     * @return Builder<DatabaseNotification>
     */
    private function ownNotifications(): Builder
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return DatabaseNotification::query()->whereMorphedTo('notifiable', $user);
    }

    /** Bildirimdeki ilk eylemin adresi; yalnız http/https kabul edilir (`javascript:` vb. reddedilir). */
    private function actionUrl(DatabaseNotification $record): ?string
    {
        $url = Arr::get($record->data, 'actions.0.url');

        return is_string($url) && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true) ? $url : null;
    }

    /**
     * Seçili bildirimleri arşivler ya da geri alır; arşivlenen bildirim okundu sayılır.
     *
     * @param  Collection<int, DatabaseNotification>  $records
     */
    private function setArchived(Collection $records, bool $archived): void
    {
        $records->each(function (DatabaseNotification $record) use ($archived): void {
            $record->forceFill([
                'archived_at' => $archived ? now() : null,
                'read_at' => $archived ? ($record->read_at ?? now()) : $record->read_at,
            ])->save();
        });
    }
}
