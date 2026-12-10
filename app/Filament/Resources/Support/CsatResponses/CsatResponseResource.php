<?php

namespace App\Filament\Resources\Support\CsatResponses;

use App\Auth\Permission;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Support\Concerns\InSupportNavigation;
use App\Filament\Resources\Support\CsatResponses\Pages\ListCsatResponses;
use App\Filament\Support\PanelUser;
use App\Models\Support\CsatResponse;
use App\Models\Support\SupportQueue;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Müşteri memnuniyeti (CSAT) sonuçları: yalnız cevaplanmış anketler, salt okunur. Yorumlar kişisel veri içermez
 * (e-posta/ad ankete kaydedilmez); düzenleme ve silme yoktur.
 */
class CsatResponseResource extends Resource
{
    use InSupportNavigation, UsesReadableRouteKey;

    protected static ?string $model = CsatResponse::class;

    protected static ?string $slug = 'support/csat';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFaceSmile;

    protected static ?int $navigationSort = 11;

    /** @var array<int, string>|null Bu istek boyunca bir kez yüklenen ajan adları. */
    private static ?array $agentNames = null;

    /** @var array<int, string>|null Bu istek boyunca bir kez yüklenen kuyruk adları. */
    private static ?array $queueNames = null;

    public static function getModelLabel(): string
    {
        return __('support_panel.csat.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support_panel.csat.plural');
    }

    public static function canViewAny(): bool
    {
        return PanelUser::find()?->hasPermission(Permission::SupportCsatView) ?? false;
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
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

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNotNull('responded_at');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('ticket:id,public_id,ticket_no,subject'))
            ->columns([
                TextColumn::make('ticket.ticket_no')->label(__('support_panel.fields.ticket_no'))->fontFamily(FontFamily::Mono)->searchable(),
                TextColumn::make('rating')
                    ->label(__('support_panel.csat.rating'))
                    ->icon(Heroicon::Star)
                    ->badge()
                    ->color(fn (?int $state): string => match (true) {
                        $state === null => 'gray',
                        $state >= 4 => 'success',
                        $state === 3 => 'warning',
                        default => 'danger',
                    })
                    ->sortable(),
                TextColumn::make('comment')->label(__('support_panel.csat.comment'))->limit(80)->tooltip(fn (CsatResponse $record): ?string => $record->comment)->placeholder('—'),
                TextColumn::make('agent_id')->label(__('support_panel.fields.assignee'))->formatStateUsing(fn (?int $state): string => self::agentNames()[$state] ?? '—'),
                TextColumn::make('queue_id')->label(__('support_panel.fields.queue'))->formatStateUsing(fn (?int $state): string => self::queueNames()[$state] ?? '—'),
                TextColumn::make('responded_at')->label(__('support_panel.csat.responded_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('responded_at', 'desc')
            ->filters([
                SelectFilter::make('rating')->label(__('support_panel.csat.rating'))->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'])->multiple(),
                SelectFilter::make('agent_id')->label(__('support_panel.fields.assignee'))->options(fn (): array => self::agentNames()),
                SelectFilter::make('queue_id')->label(__('support_panel.fields.queue'))->options(fn (): array => self::queueNames()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCsatResponses::route('/')];
    }

    /** @return array<int, string> */
    private static function agentNames(): array
    {
        return self::$agentNames ??= User::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array<int, string> */
    private static function queueNames(): array
    {
        return self::$queueNames ??= SupportQueue::query()->withTrashed()->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all();
    }
}
