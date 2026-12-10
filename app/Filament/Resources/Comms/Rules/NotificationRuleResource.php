<?php

namespace App\Filament\Resources\Comms\Rules;

use App\Enums\Comms\Audience;
use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Enums\Comms\NotificationSeverity;
use App\Enums\UserRole;
use App\Filament\Resources\Comms\Rules\Pages\ListNotificationRules;
use App\Filament\Resources\Comms\Support\EventLookup;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Comms\NotificationRule;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use UnitEnum;

/**
 * İletişim: bildirim kuralları (olay x kitle x kanal matrisinin hücreleri). Her satır bir hücredir; açma/kapama
 * tek tıkla yapılır. Kilitli hücre ve kritik ciddiyetteki olaylar değiştirilemez (kritik olaylar tercihleri aşar).
 * Kullanıcı kendi tercihlerini "Bildirim Tercihlerim" sayfasında yönetir; bu sayfa yalnız sistem kuralıdır.
 */
class NotificationRuleResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = NotificationRule::class;

    protected static ?string $slug = 'comms/rules';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 40;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.communications');
    }

    public static function getModelLabel(): string
    {
        return __('comms_panel.rules.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('comms_panel.rules.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof NotificationRule ? $record->event->label() : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof NotificationRule && ! $record->is_locked && parent::canEdit($record);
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
                TextColumn::make('event')->label(__('comms_panel.rules.fields.event'))
                    ->formatStateUsing(fn (NotificationEvent $state): string => $state->label())
                    ->description(fn (NotificationRule $record): string => $record->event->value)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereIn('event', EventLookup::matching($search)))
                    ->sortable(),
                TextColumn::make('category')->label(__('comms_panel.rules.fields.category'))
                    ->state(fn (NotificationRule $record): string => $record->event->spec()->category->label())
                    ->badge()
                    ->color('gray'),
                TextColumn::make('severity')->label(__('comms_panel.rules.fields.severity'))
                    ->state(fn (NotificationRule $record): NotificationSeverity => $record->event->spec()->severity)
                    ->badge()
                    ->formatStateUsing(fn (NotificationSeverity $state): string => __('comms.severities.'.$state->value))
                    ->color(fn (NotificationSeverity $state): string => match ($state) {
                        NotificationSeverity::Critical => 'danger',
                        NotificationSeverity::Warning => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('audience')->label(__('comms_panel.rules.fields.audience'))
                    ->state(fn (NotificationRule $record): string => self::audienceLabel($record)),
                TextColumn::make('channel')->label(__('comms_panel.rules.fields.channel'))
                    ->badge()
                    ->formatStateUsing(fn (MessageChannel $state): string => $state->label()),
                ToggleColumn::make('is_enabled')->label(__('comms_panel.rules.fields.is_enabled'))
                    ->disabled(fn (NotificationRule $record): bool => ! self::mayToggle($record))
                    ->tooltip(fn (NotificationRule $record): ?string => self::lockReason($record))
                    ->updateStateUsing(function (NotificationRule $record, bool $state): bool {
                        abort_unless(self::mayToggle($record), 403);

                        $record->forceFill(['is_enabled' => $state, 'updated_by' => auth()->id()])->save();
                        activity('comms')->performedOn($record)->event('rule_updated')->withProperties(['event' => $record->event->value, 'channel' => $record->channel->value, 'is_enabled' => $state])->log('rule_updated');

                        return $state;
                    }),
                IconColumn::make('is_locked')->label(__('comms_panel.rules.fields.is_locked'))
                    ->icon(fn (bool $state): ?Heroicon => $state ? Heroicon::OutlinedLockClosed : null)
                    ->color('gray'),
            ])
            ->defaultSort('event')
            ->filters([
                SelectFilter::make('category')->label(__('comms_panel.rules.fields.category'))
                    ->options(EventLookup::categoryOptions())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereIn('event', EventLookup::inCategoryValue($data['value']))
                        : $query),
                SelectFilter::make('channel')->label(__('comms_panel.rules.fields.channel'))
                    ->options(collect(MessageChannel::cases())->mapWithKeys(fn (MessageChannel $channel): array => [$channel->value => $channel->label()])->all()),
                SelectFilter::make('audience_type')->label(__('comms_panel.rules.fields.audience'))
                    ->options([
                        NotificationRule::TYPE_ROLE => Audience::Staff->label(),
                        Audience::Customer->value => Audience::Customer->label(),
                        Audience::Contact->value => Audience::Contact->label(),
                    ]),
                TernaryFilter::make('is_enabled')->label(__('comms_panel.rules.fields.is_enabled')),
                TernaryFilter::make('is_locked')->label(__('comms_panel.rules.fields.is_locked')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListNotificationRules::route('/')];
    }

    /** Hücre değiştirilebilir mi: izin var, hücre kilitli değil, olay kritik değil (kritik olaylar kuralı aşar). */
    public static function mayToggle(NotificationRule $record): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ! $record->is_locked
            && $record->event->spec()->severity !== NotificationSeverity::Critical
            && Gate::forUser($user)->allows('update', $record);
    }

    private static function lockReason(NotificationRule $record): ?string
    {
        return match (true) {
            $record->is_locked => Lang::string('comms_panel.rules.locked_hint'),
            $record->event->spec()->severity === NotificationSeverity::Critical => Lang::string('comms_panel.rules.critical_hint'),
            default => null,
        };
    }

    private static function audienceLabel(NotificationRule $record): string
    {
        if ($record->audience_type === NotificationRule::TYPE_ROLE) {
            return Audience::Staff->label().' · '.(UserRole::tryFrom($record->audience_role)?->label() ?? $record->audience_role);
        }

        return Audience::tryFrom($record->audience_type)?->label() ?? $record->audience_type;
    }
}
