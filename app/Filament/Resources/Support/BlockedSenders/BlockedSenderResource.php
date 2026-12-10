<?php

namespace App\Filament\Resources\Support\BlockedSenders;

use App\Enums\Support\BlockedSenderType;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Support\BlockedSenders\Pages\ManageBlockedSenders;
use App\Filament\Resources\Support\Concerns\InSupportNavigation;
use App\Models\Support\BlockedSender;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

/** Engelli göndericiler: e-posta, alan adı veya IP; engellenen kaynaktan talep açılmaz. */
class BlockedSenderResource extends Resource
{
    use InSupportNavigation, UsesReadableRouteKey;

    protected static ?string $model = BlockedSender::class;

    protected static ?string $slug = 'support/blocked-senders';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static ?int $navigationSort = 9;

    public static function getModelLabel(): string
    {
        return __('support_panel.blocked.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('support_panel.blocked.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof BlockedSender ? $record->value : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->label(__('support_panel.fields.type'))->options(BlockedSenderType::class)->required()->default(BlockedSenderType::Email->value),
            TextInput::make('value')
                ->label(__('support_panel.blocked.value'))
                ->required()
                ->maxLength(190)
                ->unique(
                    table: BlockedSender::class,
                    column: 'value',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('type', self::typeFrom($get('type'))?->value),
                )
                ->rules([
                    fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        if (! self::matchesType(self::typeFrom($get('type')), (string) $value)) {
                            $fail(__('support_panel.blocked.invalid_value'));
                        }
                    },
                ]),
            TextInput::make('reason')->label(__('support_panel.blocked.reason'))->maxLength(255),
            DateTimePicker::make('expires_at')->label(__('support_panel.blocked.expires_at'))->native(false)->helperText(__('support_panel.blocked.expires_help')),
        ]);
    }

    /** Form durumu türü enum ya da metin olarak verebilir; ikisi de çözülür. */
    private static function typeFrom(mixed $state): ?BlockedSenderType
    {
        return $state instanceof BlockedSenderType ? $state : BlockedSenderType::tryFrom((string) $state);
    }

    /** Değer seçilen türe uyuyor mu: e-posta adresi, alan adı (en az iki etiket) ya da IP adresi. */
    private static function matchesType(?BlockedSenderType $type, string $value): bool
    {
        $value = trim($value);

        return match ($type) {
            BlockedSenderType::Email => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            BlockedSenderType::Domain => filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false && str_contains($value, '.'),
            BlockedSenderType::Ip => filter_var($value, FILTER_VALIDATE_IP) !== false,
            null => false,
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')->label(__('support_panel.fields.type'))->badge()->sortable(),
                TextColumn::make('value')->label(__('support_panel.blocked.value'))->searchable(),
                TextColumn::make('reason')->label(__('support_panel.blocked.reason'))->limit(60)->placeholder('—'),
                TextColumn::make('expires_at')->label(__('support_panel.blocked.expires_at'))->dateTime()->placeholder(__('support_panel.blocked.permanent'))->sortable(),
                TextColumn::make('created_at')->label(__('support_panel.fields.created_at'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([SelectFilter::make('type')->label(__('support_panel.fields.type'))->options(BlockedSenderType::class)])
            ->recordActions([EditAction::make()->iconButton(), DeleteAction::make()->iconButton()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBlockedSenders::route('/')];
    }
}
