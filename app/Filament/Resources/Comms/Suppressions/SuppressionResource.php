<?php

namespace App\Filament\Resources\Comms\Suppressions;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\SuppressionReason;
use App\Filament\Resources\Comms\Suppressions\Pages\ManageSuppressions;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Comms\Suppression;
use App\Models\User;
use App\Services\Comms\Address;
use App\Services\Comms\Sms\PhoneNormalizer;
use App\Services\Comms\SuppressionService;
use App\Support\Security\SudoMode;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * İletişim: bastırma listesi. Bu listedeki adreslere e-posta/SMS gönderilmez. Kayıt silinmez: kaldırma
 * `lifted_at` doldurur ve iz kalır. Elle ekleme ve kaldırma `message_suppressions.manage` ister;
 * şikayet (complaint) kaydını kaldırmak ayrıca parola doğrulaması (sudo) gerektirir.
 */
class SuppressionResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = Suppression::class;

    protected static ?string $slug = 'comms/suppressions';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static ?int $navigationSort = 30;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.communications');
    }

    public static function getModelLabel(): string
    {
        return __('comms_panel.suppressions.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('comms_panel.suppressions.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof Suppression ? Address::mask($record->address_encrypted, $record->channel) : null;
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

    /** Elle ekleme formu. */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('channel')
                ->label(__('comms_panel.suppressions.fields.channel'))
                ->options([
                    MessageChannel::Mail->value => MessageChannel::Mail->label(),
                    MessageChannel::Sms->value => MessageChannel::Sms->label(),
                ])
                ->default(MessageChannel::Mail->value)
                ->required()
                ->live()
                ->selectablePlaceholder(false),
            TextInput::make('address')
                ->label(__('comms_panel.suppressions.fields.address'))
                ->required()
                ->maxLength(255)
                ->autocomplete(false)
                ->rule(fn (Get $get): Closure => self::addressRule((string) $get('channel'))),
            Textarea::make('note')->label(__('comms_panel.suppressions.fields.note'))->rows(2)->maxLength(500),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('channel')->label(__('comms_panel.suppressions.fields.channel'))
                    ->badge()
                    ->formatStateUsing(fn (MessageChannel $state): string => $state->label()),
                TextColumn::make('address')->label(__('comms_panel.suppressions.fields.address'))
                    ->state(fn (Suppression $record): string => Address::mask($record->address_encrypted, $record->channel))
                    ->fontFamily(FontFamily::Mono)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereIn('address_hash', [Address::hash(MessageChannel::Mail, $search), Address::hash(MessageChannel::Sms, $search)])),
                TextColumn::make('reason')->label(__('comms_panel.suppressions.fields.reason'))
                    ->badge()
                    ->formatStateUsing(fn (SuppressionReason $state): string => __('comms.suppression_reasons.'.$state->value))
                    ->color(fn (SuppressionReason $state): string => $state === SuppressionReason::Manual ? 'gray' : 'warning'),
                TextColumn::make('status')->label(__('comms_panel.suppressions.fields.status'))
                    ->state(fn (Suppression $record): string => self::statusOf($record))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('comms_panel.suppressions.status.'.$state))
                    ->color(fn (string $state): string => $state === 'active' ? 'danger' : 'gray'),
                TextColumn::make('note')->label(__('comms_panel.suppressions.fields.note'))->limit(40)->placeholder('—')->toggleable(),
                TextColumn::make('created_at')->label(__('comms_panel.suppressions.fields.created_at'))->since()->sortable(),
                TextColumn::make('lifted_at')->label(__('comms_panel.suppressions.fields.lifted_at'))->dateTime()->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('channel')->label(__('comms_panel.suppressions.fields.channel'))
                    ->options([
                        MessageChannel::Mail->value => MessageChannel::Mail->label(),
                        MessageChannel::Sms->value => MessageChannel::Sms->label(),
                    ]),
                SelectFilter::make('reason')->label(__('comms_panel.suppressions.fields.reason'))
                    ->options(collect(SuppressionReason::cases())->mapWithKeys(fn (SuppressionReason $reason): array => [$reason->value => __('comms.suppression_reasons.'.$reason->value)])->all()),
                TernaryFilter::make('effective')->label(__('comms_panel.suppressions.filters.active'))
                    ->queries(
                        true: fn (Builder $query): Builder => Suppression::query()->mergeConstraintsFrom($query)->effective(),
                        false: fn (Builder $query): Builder => $query->whereNotNull('lifted_at'),
                    )
                    ->default(true),
            ])
            ->recordActions([self::liftAction()]);
    }

    /** Geçerli kaydı kaldırır (silmez). Şikayet kaydı için parola doğrulaması ister. */
    public static function liftAction(): Action
    {
        return Action::make('lift')
            ->label(__('comms_panel.suppressions.actions.lift'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->visible(fn (Suppression $record): bool => Gate::allows('lift', $record) && $record->isEffective())
            ->modalHeading(__('comms_panel.suppressions.lift.heading'))
            ->modalDescription(__('comms_panel.suppressions.lift.description'))
            ->schema(fn (Suppression $record): array => $record->reason === SuppressionReason::Complaint ? SudoMode::fields() : [])
            ->action(function (Suppression $record, array $data): void {
                Gate::authorize('lift', $record);
                abort_unless($record->isEffective(), 403);

                if ($record->reason === SuppressionReason::Complaint && ! SudoMode::verify($data)) {
                    return;
                }

                $actor = auth()->user();
                app(SuppressionService::class)->lift($record, $actor instanceof User ? $actor->getKey() : null);

                Notification::make()->success()->title(__('comms_panel.suppressions.lift.done'))->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ManageSuppressions::route('/')];
    }

    private static function statusOf(Suppression $record): string
    {
        return match (true) {
            $record->lifted_at !== null => 'lifted',
            $record->expires_at !== null && $record->expires_at->isPast() => 'expired',
            default => 'active',
        };
    }

    /** Adresi kanalına göre doğrular: e-posta ya da geçerli telefon numarası. */
    private static function addressRule(string $channel): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($channel): void {
            $valid = $channel === MessageChannel::Sms->value
                ? is_string($value) && PhoneNormalizer::make()->toE164($value) !== null
                : is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;

            if (! $valid) {
                $fail(__('comms_panel.suppressions.validation.address'));
            }
        };
    }
}
