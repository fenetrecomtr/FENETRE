<?php

namespace App\Filament\Resources\Api\WebhookDeliveries;

use App\Auth\Permission;
use App\Filament\Resources\Api\WebhookDeliveries\Pages\ListWebhookDeliveries;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Api\WebhookDelivery;
use App\Models\Api\WebhookEndpoint;
use App\Services\Webhooks\WebhookDispatcher;
use App\Services\Webhooks\WebhookEventType;
use App\Support\Security\SudoMode;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;
use UnitEnum;

/**
 * Geliştirici: webhook teslimat günlüğü (salt okunur). Kayıt oluşturma/düzenleme/silme yoktur; tek yazma eylemi,
 * parola doğrulamalı (sudo) "Yeniden Oynat"tır ve yeni bir teslimat kaydı üretir (aynı olay kimliğiyle).
 */
class WebhookDeliveryResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = WebhookDelivery::class;

    protected static ?string $slug = 'developer/webhook-deliveries';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?int $navigationSort = 30;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.developer');
    }

    public static function getModelLabel(): string
    {
        return __('api.deliveries.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('api.deliveries.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof WebhookDelivery ? $record->event : null;
    }

    public static function canViewAny(): bool
    {
        return Gate::allows(Permission::WebhookDeliveriesView->value);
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
            ->modifyQueryUsing(fn ($query) => $query->with('endpoint:id,name'))
            ->columns([
                TextColumn::make('created_at')->label(__('api.deliveries.fields.created_at'))->dateTime()->since()->sortable(),
                TextColumn::make('endpoint.name')->label(__('api.deliveries.fields.endpoint')),
                TextColumn::make('event')->label(__('api.deliveries.fields.event'))->fontFamily(FontFamily::Mono),
                TextColumn::make('attempt')->label(__('api.deliveries.fields.attempt'))->numeric(),
                TextColumn::make('status')->label(__('api.deliveries.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('api.deliveries.status.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        WebhookDelivery::STATUS_SUCCEEDED => 'success',
                        WebhookDelivery::STATUS_RETRYING, WebhookDelivery::STATUS_PENDING => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('response_status')->label(__('api.deliveries.fields.response_status'))->placeholder('—'),
                TextColumn::make('duration_ms')->label(__('api.deliveries.fields.duration'))->suffix(' ms')->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('api.deliveries.fields.status'))
                    ->options(array_combine(
                        [WebhookDelivery::STATUS_PENDING, WebhookDelivery::STATUS_RETRYING, WebhookDelivery::STATUS_SUCCEEDED, WebhookDelivery::STATUS_FAILED, WebhookDelivery::STATUS_ABANDONED],
                        array_map(fn (string $status): string => __('api.deliveries.status.'.$status), [WebhookDelivery::STATUS_PENDING, WebhookDelivery::STATUS_RETRYING, WebhookDelivery::STATUS_SUCCEEDED, WebhookDelivery::STATUS_FAILED, WebhookDelivery::STATUS_ABANDONED]),
                    )),
                SelectFilter::make('webhook_endpoint_id')->label(__('api.deliveries.fields.endpoint'))
                    ->options(fn (): array => WebhookEndpoint::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('event')->label(__('api.deliveries.fields.event'))
                    ->options(collect(WebhookEventType::cases())->mapWithKeys(fn (WebhookEventType $event): array => [$event->value => $event->label()])->all()),
            ])
            ->recordActions([self::responseAction(), self::replayAction()]);
    }

    /** Alıcının döndürdüğü yanıtı (en çok ilk 2 KB) ve hata metnini gösterir. */
    public static function responseAction(): Action
    {
        return Action::make('response')
            ->label(__('api.deliveries.actions.response'))
            ->icon(Heroicon::OutlinedEye)
            ->modalHeading(__('api.deliveries.response.heading'))
            ->modalDescription(fn (WebhookDelivery $record): HtmlString => new HtmlString(
                '<pre class="whitespace-pre-wrap break-all text-sm">'.e(trim(implode("\n\n", array_filter([
                    $record->response_status !== null ? 'HTTP '.$record->response_status : null,
                    $record->error,
                    $record->response_body,
                ])) ?: __('api.deliveries.response.empty'))).'</pre>',
            ))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('api.actions.close'));
    }

    /** Teslimatı aynı olay kimliğiyle yeniden gönderir. */
    public static function replayAction(): Action
    {
        return Action::make('replay')
            ->label(__('api.deliveries.actions.replay'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->visible(fn (WebhookDelivery $record): bool => Gate::allows(Permission::WebhooksReplay->value) && $record->payload !== null)
            ->modalHeading(__('api.deliveries.replay.heading'))
            ->modalDescription(__('api.deliveries.replay.description'))
            ->schema(SudoMode::fields())
            ->action(function (WebhookDelivery $record, array $data): void {
                Gate::authorize(Permission::WebhooksReplay->value);

                if (! SudoMode::verify($data)) {
                    return;
                }

                try {
                    app(WebhookDispatcher::class)->replay($record);
                } catch (InvalidArgumentException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title(__('api.deliveries.replay.done'))->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListWebhookDeliveries::route('/')];
    }
}
