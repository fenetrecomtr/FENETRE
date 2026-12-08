<?php

namespace App\Filament\Resources\Api\ApiTokens;

use App\Auth\Permission;
use App\Filament\Resources\Api\ApiTokens\Pages\ManageApiTokens;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Api\ApiRequestLog;
use App\Models\Api\PersonalAccessToken;
use App\Models\User;
use App\Services\Api\ApiOptions;
use App\Services\Api\ApiScope;
use App\Services\Api\IpOrCidrRule;
use App\Services\Api\IssuedToken;
use App\Services\Api\TokenService;
use App\Support\Security\SudoMode;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use InvalidArgumentException;
use UnitEnum;

/**
 * Geliştirici: API jetonları. Kullanıcı yalnız kendi jetonlarını görür/yönetir; başkasının jetonları `api_tokens.view_all`,
 * başkası adına oluşturma `api_tokens.create_for_others`, başkasının jetonunu iptal `api_tokens.revoke_all` ister.
 * Ham jeton YALNIZ oluşturma/yenileme anında bir kez gösterilir (kalıcı bildirim); sonradan hiçbir yerden okunamaz.
 * Oluşturma, yenileme ve iptal parola doğrulaması (sudo) ister.
 */
class ApiTokenResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = PersonalAccessToken::class;

    protected static ?string $slug = 'developer/api-tokens';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.developer');
    }

    public static function getModelLabel(): string
    {
        return __('api.tokens.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('api.tokens.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof PersonalAccessToken ? $record->name : null;
    }

    public static function canViewAny(): bool
    {
        return Gate::allows(Permission::ApiTokensView->value) || Gate::allows(Permission::ApiTokensViewAll->value);
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof PersonalAccessToken && self::canSee($record);
    }

    public static function canCreate(): bool
    {
        return Gate::allows(Permission::ApiTokensCreate->value);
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

    /** Kullanıcı yalnız yetkisi olduğu jetonları görür (başkasınınkini tüm-görme izni olmadan göremez). */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['tokenable']);

        if (Gate::allows(Permission::ApiTokensViewAll->value)) {
            return $query;
        }

        $user = auth()->user();

        return $query
            ->where('tokenable_type', (new User)->getMorphClass())
            ->where('tokenable_id', $user instanceof User ? $user->getKey() : 0);
    }

    /** Oluşturma formu (jeton oluşturma modalında kullanılır). */
    public static function form(Schema $schema): Schema
    {
        $actor = auth()->user();
        $canOthers = Gate::allows(Permission::ApiTokensCreateForOthers->value);

        return $schema->components([
            TextInput::make('name')->label(__('api.tokens.fields.name'))->required()->maxLength(120),
            Textarea::make('description')->label(__('api.tokens.fields.description'))->rows(2)->maxLength(255),
            Select::make('owner_id')
                ->label(__('api.tokens.fields.owner'))
                ->options(fn (): array => User::query()->where('is_active', true)->get()
                    ->filter(fn (User $user): bool => ! $actor instanceof User || $user->role->rank() <= $actor->role->rank())
                    ->sortBy('name')->pluck('name', 'id')->all())
                ->default($actor instanceof User ? $actor->getKey() : null)
                ->visible($canOthers)
                ->live()
                ->required()
                ->selectablePlaceholder(false),
            TextInput::make('days')
                ->label(__('api.tokens.fields.days'))
                ->helperText(__('api.tokens.fields.days_help', ['max' => ApiOptions::tokenMaxDays()]))
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(ApiOptions::tokenMaxDays())
                ->default(ApiOptions::tokenDefaultDays())
                ->required(),
            CheckboxList::make('scopes')
                ->label(__('api.tokens.fields.scopes'))
                ->helperText(__('api.tokens.fields.scopes_help'))
                ->options(fn (Get $get): array => self::scopeOptions((int) ($get('owner_id') ?: ($actor instanceof User ? $actor->getKey() : 0))))
                ->required()
                ->columns(2),
            TagsInput::make('ip_allowlist')
                ->label(__('api.tokens.fields.ip_allowlist'))
                ->helperText(ApiOptions::requireIpAllowlist() ? __('api.tokens.fields.ip_allowlist_required') : __('api.tokens.fields.ip_allowlist_help'))
                ->required(ApiOptions::requireIpAllowlist())
                ->nestedRecursiveRules([new IpOrCidrRule]),
            ...SudoMode::fields(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('api.tokens.fields.name'))->searchable()->description(fn (PersonalAccessToken $record): ?string => $record->description),
                TextColumn::make('tokenable.name')->label(__('api.tokens.fields.owner'))->visible(fn (): bool => Gate::allows(Permission::ApiTokensViewAll->value)),
                TextColumn::make('abilities')->label(__('api.tokens.fields.scopes'))
                    ->badge()
                    ->state(fn (PersonalAccessToken $record): array => array_values(array_diff($record->abilities ?? [], [ApiScope::Access->value])))
                    ->fontFamily(FontFamily::Mono),
                TextColumn::make('expires_at')->label(__('api.tokens.fields.expires_at'))
                    ->dateTime()
                    ->color(fn (PersonalAccessToken $record): ?string => $record->status() === PersonalAccessToken::STATUS_ACTIVE && $record->expires_at?->lessThanOrEqualTo(now()->addDays(7)) ? 'warning' : null),
                TextColumn::make('last_used_at')->label(__('api.tokens.fields.last_used'))
                    ->since()
                    ->placeholder(__('api.tokens.never_used'))
                    ->description(fn (PersonalAccessToken $record): ?string => $record->last_used_ip),
                TextColumn::make('status')->label(__('api.tokens.fields.status'))
                    ->state(fn (PersonalAccessToken $record): string => $record->status())
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('api.tokens.status.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        PersonalAccessToken::STATUS_ACTIVE => 'success',
                        PersonalAccessToken::STATUS_REVOKED => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('api.tokens.fields.status'))
                    ->options([
                        PersonalAccessToken::STATUS_ACTIVE => __('api.tokens.status.active'),
                        PersonalAccessToken::STATUS_EXPIRED => __('api.tokens.status.expired'),
                        PersonalAccessToken::STATUS_REVOKED => __('api.tokens.status.revoked'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        PersonalAccessToken::STATUS_ACTIVE => $query->whereNull('revoked_at')->where('expires_at', '>', now()),
                        PersonalAccessToken::STATUS_EXPIRED => $query->whereNull('revoked_at')->where('expires_at', '<=', now()),
                        PersonalAccessToken::STATUS_REVOKED => $query->whereNotNull('revoked_at'),
                        default => $query,
                    }),
            ])
            ->recordActions([self::usageAction(), self::renewAction(), self::revokeAction()]);
    }

    /** Son 30 günün kullanım özeti (`api_logs.view`): istek, hata ve hız sınırı aşımı sayıları. */
    public static function usageAction(): Action
    {
        return Action::make('usage')
            ->label(__('api.tokens.actions.usage'))
            ->icon(Heroicon::OutlinedChartBar)
            ->visible(fn (PersonalAccessToken $record): bool => Gate::allows(Permission::ApiLogsView->value) && self::canSee($record))
            ->modalHeading(fn (PersonalAccessToken $record): string => __('api.tokens.usage.heading', ['name' => $record->name]))
            ->modalDescription(function (PersonalAccessToken $record): HtmlString {
                $since = now()->subDays(30);
                $base = ApiRequestLog::query()->where('token_id', $record->getKey())->where('created_at', '>=', $since);

                return new HtmlString(e(__('api.tokens.usage.summary', [
                    'requests' => (clone $base)->count(),
                    'errors' => (clone $base)->where('status', '>=', 400)->count(),
                    'limited' => (clone $base)->where('status', 429)->count(),
                ])));
            })
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('api.actions.close'));
    }

    /** Yeni jeton üretir; eski jeton 24 saat sonra düşer. */
    public static function renewAction(): Action
    {
        return Action::make('renew')
            ->label(__('api.tokens.actions.renew'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->visible(fn (PersonalAccessToken $record): bool => $record->status() === PersonalAccessToken::STATUS_ACTIVE && self::canManage($record))
            ->modalHeading(__('api.tokens.renew.heading'))
            ->modalDescription(__('api.tokens.renew.description', ['hours' => TokenService::RENEW_GRACE_HOURS]))
            ->schema(SudoMode::fields())
            ->action(function (PersonalAccessToken $record, array $data): void {
                abort_unless(self::canManage($record), 403);

                if (! SudoMode::verify($data)) {
                    return;
                }

                try {
                    $issued = app(TokenService::class)->renew($record, auth()->user() instanceof User ? auth()->user() : null);
                } catch (InvalidArgumentException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                self::announce($issued);
            });
    }

    /** Jetonu anında geçersiz kılar. */
    public static function revokeAction(): Action
    {
        return Action::make('revoke')
            ->label(__('api.tokens.actions.revoke'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (PersonalAccessToken $record): bool => ! $record->isRevoked() && self::canManage($record))
            ->requiresConfirmation()
            ->modalHeading(__('api.tokens.revoke.heading'))
            ->modalDescription(__('api.tokens.revoke.description'))
            ->schema(SudoMode::fields())
            ->action(function (PersonalAccessToken $record, array $data): void {
                abort_unless(self::canManage($record), 403);

                if (! SudoMode::verify($data)) {
                    return;
                }

                app(TokenService::class)->revoke($record, auth()->user() instanceof User ? auth()->user() : null);

                Notification::make()->success()->title(__('api.tokens.revoke.done'))->send();
            });
    }

    /**
     * Ham jetonu kalıcı bildirimle GÖSTERİR. Bildirim kapatılınca değer ekrandan da kaybolur; sunucuda saklanmadığı için tekrar üretilemez.
     */
    public static function announce(IssuedToken $issued): void
    {
        Notification::make()
            ->success()
            ->persistent()
            ->title(__('api.tokens.created.title'))
            ->body(new HtmlString(
                e(__('api.tokens.created.body')).'<br><code>'.e($issued->plainText).'</code>',
            ))
            ->actions([self::copyAction($issued->plainText)])
            ->send();
    }

    /** Ham değeri panoya kopyalayan bildirim düğmesi. */
    public static function copyAction(string $value): Action
    {
        return Action::make('copy')
            ->label(__('api.actions.copy'))
            ->icon(Heroicon::OutlinedClipboard)
            ->button()
            ->alpineClickHandler('navigator.clipboard.writeText('.Js::from($value)->toHtml().')');
    }

    /**
     * Yeni jeton için seçilebilir kapsamlar: yalnız sahibin rol izninin verdikleri.
     *
     * @return array<string, string>
     */
    public static function scopeOptions(int $ownerId): array
    {
        $owner = User::query()->find($ownerId);

        if (! $owner instanceof User) {
            return [];
        }

        $options = [];

        foreach (ApiScope::grantableTo($owner) as $scope) {
            $options[$scope->value] = $scope->label();
        }

        return $options;
    }

    /** Kullanıcı bu jetonu listede görebilir mi (kendi jetonu ya da tümünü görme izni)? */
    private static function canSee(PersonalAccessToken $token): bool
    {
        return Gate::allows(Permission::ApiTokensViewAll->value) || self::isOwn($token);
    }

    /** Kullanıcı bu jetonu iptal/yenileyebilir mi? Kendi jetonu `api_tokens.revoke`, başkasınınki `api_tokens.revoke_all` ister. */
    private static function canManage(PersonalAccessToken $token): bool
    {
        return self::isOwn($token)
            ? Gate::allows(Permission::ApiTokensRevoke->value)
            : Gate::allows(Permission::ApiTokensRevokeAll->value);
    }

    private static function isOwn(PersonalAccessToken $token): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $token->tokenable_type === $user->getMorphClass()
            && (int) $token->tokenable_id === (int) $user->getKey();
    }

    public static function getPages(): array
    {
        return ['index' => ManageApiTokens::route('/')];
    }
}
