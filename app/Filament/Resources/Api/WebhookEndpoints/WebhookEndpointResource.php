<?php

namespace App\Filament\Resources\Api\WebhookEndpoints;

use App\Auth\Permission;
use App\Filament\Resources\Api\ApiTokens\ApiTokenResource;
use App\Filament\Resources\Api\WebhookEndpoints\Pages\ManageWebhookEndpoints;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Api\WebhookEndpoint;
use App\Services\Webhooks\UnsafeWebhookUrl;
use App\Services\Webhooks\WebhookDispatcher;
use App\Services\Webhooks\WebhookEndpointService;
use App\Services\Webhooks\WebhookEventType;
use App\Services\Webhooks\WebhookSecretRotator;
use App\Services\Webhooks\WebhookUrlGuard;
use App\Support\Security\SudoMode;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Geliştirici: giden webhook uçları. Gizli anahtar oluşturmada ve döndürmede YALNIZ bir kez gösterilir; sonradan okunamaz
 * ve forma geri doldurulmaz. Adres her kayıtta SSRF korumasından geçer. Anahtar döndürme ve yeniden oynatma parola
 * doğrulaması (sudo) ister.
 */
class WebhookEndpointResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = WebhookEndpoint::class;

    protected static ?string $slug = 'developer/webhooks';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.developer');
    }

    public static function getModelLabel(): string
    {
        return __('api.webhooks.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('api.webhooks.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof WebhookEndpoint ? $record->name : null;
    }

    public static function canViewAny(): bool
    {
        return Gate::allows(Permission::WebhooksView->value);
    }

    public static function canView(Model $record): bool
    {
        return Gate::allows(Permission::WebhooksView->value);
    }

    public static function canCreate(): bool
    {
        return Gate::allows(Permission::WebhooksCreate->value);
    }

    public static function canEdit(Model $record): bool
    {
        return Gate::allows(Permission::WebhooksUpdate->value);
    }

    public static function canDelete(Model $record): bool
    {
        return Gate::allows(Permission::WebhooksDelete->value);
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('api.webhooks.fields.name'))->required()->maxLength(120),
            TextInput::make('url')
                ->label(__('api.webhooks.fields.url'))
                ->helperText(__('api.webhooks.fields.url_help'))
                ->url()
                ->required()
                ->maxLength(2000)
                ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                    try {
                        app(WebhookUrlGuard::class)->resolve((string) $value);
                    } catch (UnsafeWebhookUrl $exception) {
                        $fail($exception->getMessage());
                    }
                }),
            Textarea::make('description')->label(__('api.webhooks.fields.description'))->rows(2)->maxLength(255),
            CheckboxList::make('events')
                ->label(__('api.webhooks.fields.events'))
                ->options(self::eventOptions())
                ->required()
                ->searchable()
                ->bulkToggleable()
                ->columns(2),
            // Adres ve olay listesi, kişisel verinin nereye akacağını belirler: parola doğrulaması ister.
            ...SudoMode::fields(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('api.webhooks.fields.name'))->searchable(),
                TextColumn::make('url')->label(__('api.webhooks.fields.url'))->limit(48)->fontFamily(FontFamily::Mono)->tooltip(fn (WebhookEndpoint $record): string => $record->url),
                TextColumn::make('events_count')->label(__('api.webhooks.fields.events_count'))->counts('events'),
                TextColumn::make('status')->label(__('api.webhooks.fields.status'))
                    ->state(fn (WebhookEndpoint $record): string => $record->statusKey())
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('api.webhooks.status.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'auto_disabled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('last_success_at')->label(__('api.webhooks.fields.last_success'))->since()->placeholder('—'),
                TextColumn::make('last_failure_at')->label(__('api.webhooks.fields.last_failure'))->since()->placeholder('—'),
                TextColumn::make('consecutive_failures')->label(__('api.webhooks.fields.consecutive_failures'))->numeric(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('api.webhooks.fields.status'))
                    ->options(['active' => __('api.webhooks.status.active'), 'disabled' => __('api.webhooks.status.disabled')])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'active' => $query->where('is_active', true),
                        'disabled' => $query->where('is_active', false),
                        default => $query,
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, WebhookEndpoint $record): array => [...$data, 'events' => $record->events()->pluck('event')->all()])
                    ->using(function (WebhookEndpoint $record, array $data): Model {
                        Gate::authorize(Permission::WebhooksUpdate->value);

                        if (! SudoMode::verify($data)) {
                            throw new Halt;
                        }

                        return app(WebhookEndpointService::class)->update(
                            $record,
                            ['name' => $data['name'], 'url' => $data['url'], 'description' => $data['description'] ?? null],
                            array_values((array) $data['events']),
                        );
                    }),
                self::testAction(),
                self::toggleAction(),
                self::rotateAction(),
                DeleteAction::make(),
            ]);
    }

    /** `webhook.test` örnek olayını yalnız bu uca gönderir. */
    public static function testAction(): Action
    {
        return Action::make('test')
            ->label(__('api.webhooks.actions.test'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->visible(fn (WebhookEndpoint $record): bool => $record->is_active && Gate::allows(Permission::WebhooksUpdate->value))
            ->action(function (WebhookEndpoint $record): void {
                Gate::authorize(Permission::WebhooksUpdate->value);
                app(WebhookDispatcher::class)->sendTest($record);

                Notification::make()->success()->title(__('api.webhooks.test_queued'))->send();
            });
    }

    /** Ucu elle pasifleştirir veya yeniden etkinleştirir (hata sayacı sıfırlanır). */
    public static function toggleAction(): Action
    {
        return Action::make('toggle')
            ->label(fn (WebhookEndpoint $record): string => $record->is_active ? __('api.webhooks.actions.disable') : __('api.webhooks.actions.enable'))
            ->icon(fn (WebhookEndpoint $record) => $record->is_active ? Heroicon::OutlinedPause : Heroicon::OutlinedPlay)
            ->visible(fn (): bool => Gate::allows(Permission::WebhooksUpdate->value))
            ->requiresConfirmation()
            ->action(function (WebhookEndpoint $record): void {
                Gate::authorize(Permission::WebhooksUpdate->value);

                if ($record->is_active) {
                    $record->disable(WebhookEndpoint::DISABLED_MANUAL);
                } else {
                    $record->enable();
                }
            });
    }

    /** Gizli anahtarı yeniler; eski anahtar 24 saat çift imza için geçerli kalır. Yeni değer bir kez gösterilir. */
    public static function rotateAction(): Action
    {
        return Action::make('rotate')
            ->label(__('api.webhooks.actions.rotate'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->visible(fn (): bool => Gate::allows(Permission::WebhooksRotateSecret->value))
            ->modalHeading(__('api.webhooks.rotate.heading'))
            ->modalDescription(__('api.webhooks.rotate.description', ['hours' => WebhookSecretRotator::GRACE_HOURS]))
            ->schema(SudoMode::fields())
            ->action(function (WebhookEndpoint $record, array $data): void {
                Gate::authorize(Permission::WebhooksRotateSecret->value);

                if (! SudoMode::verify($data)) {
                    return;
                }

                self::announceSecret(app(WebhookSecretRotator::class)->rotate($record));
            });
    }

    /** Gizli anahtarı kalıcı bildirimle bir kez gösterir. */
    public static function announceSecret(string $secret): void
    {
        Notification::make()
            ->success()
            ->persistent()
            ->title(__('api.webhooks.secret.title'))
            ->body(new HtmlString(e(__('api.webhooks.secret.body')).'<br><code>'.e($secret).'</code>'))
            ->actions([ApiTokenResource::copyAction($secret)])
            ->send();
    }

    /** @return array<string, string> */
    private static function eventOptions(): array
    {
        $options = [];

        foreach (WebhookEventType::subscribable() as $event) {
            $options[$event->value] = $event->label();
        }

        return $options;
    }

    public static function getPages(): array
    {
        return ['index' => ManageWebhookEndpoints::route('/')];
    }
}
