<?php

namespace App\Filament\Resources\Billing\TaxRates;

use App\Filament\Resources\Billing\Concerns\InSystemNavigationGroup;
use App\Filament\Resources\Billing\TaxRates\Pages\CreateTaxRate;
use App\Filament\Resources\Billing\TaxRates\Pages\EditTaxRate;
use App\Filament\Resources\Billing\TaxRates\Pages\ListTaxRates;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Support\TranslatableForm;
use App\Models\Billing\TaxRate;
use App\Support\Countries;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;

/**
 * Sistem: Vergi Oranları. Yalnız Sahip yönetir (kritik izin); oran silinmez, geçerlilik bitiş tarihiyle kapatılır
 * (eski faturaların dayanağı korunur).
 */
class TaxRateResource extends Resource
{
    use InSystemNavigationGroup, UsesReadableRouteKey;

    protected static ?string $model = TaxRate::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?int $navigationSort = 71;

    public static function getModelLabel(): string
    {
        return __('billing_panel.tax_rates.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('billing_panel.tax_rates.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof TaxRate ? $record->code : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('billing_panel.tax_rates.model'))->columns(2)->schema([
                TextInput::make('code')->label(__('billing_panel.fields.code'))->required()->maxLength(40)->alphaDash()->unique(ignoreRecord: true)->extraInputAttributes(['class' => 'font-mono']),
                Select::make('country_code')->label(__('billing_panel.fields.country'))->options(fn (): array => Countries::options(app()->getLocale()))->searchable()->required(),
                TextInput::make('rate')->label(__('billing_panel.tax_rates.rate'))->required()->numeric()->minValue(0)->maxValue(100)->rule('decimal:0,4')->suffix('%'),
                Toggle::make('is_default')->label(__('billing_panel.tax_rates.is_default'))->inline(false)
                    ->rules([
                        // Aynı ülkede aynı gün başlayan iki varsayılan oran, hesaplamada hangisinin seçileceğini belirsiz bırakır.
                        fn (Get $get, ?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                            if (! $value || blank($get('country_code')) || blank($get('valid_from'))) {
                                return;
                            }

                            $conflict = TaxRate::query()
                                ->where('country_code', $get('country_code'))
                                ->where('is_default', true)
                                ->whereDate('valid_from', $get('valid_from'))
                                ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                                ->exists();

                            if ($conflict) {
                                $fail(__('billing_panel.tax_rates.default_conflict'));
                            }
                        },
                    ]),
                DatePicker::make('valid_from')->label(__('billing_panel.tax_rates.valid_from'))->required(),
                DatePicker::make('valid_to')->label(__('billing_panel.tax_rates.valid_to'))->afterOrEqual('valid_from'),
                TranslatableForm::tabs(['name' => 'text'], ['name' => __('billing_panel.fields.name')])->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('country_code')->label(__('billing_panel.fields.country'))->badge()->color('gray')->sortable()->searchable(),
                TextColumn::make('code')->label(__('billing_panel.fields.code'))->fontFamily(FontFamily::Mono)->searchable(),
                TextColumn::make('name')->label(__('billing_panel.fields.name')),
                TextColumn::make('rate')->label(__('billing_panel.tax_rates.rate'))->alignEnd()->sortable()
                    ->state(fn (TaxRate $record): string => Number::percentage((float) $record->rate, maxPrecision: 4, locale: app()->getLocale()) ?: '—'),
                TextColumn::make('valid_from')->label(__('billing_panel.tax_rates.valid_from'))->date()->sortable(),
                TextColumn::make('valid_to')->label(__('billing_panel.tax_rates.valid_to'))->date()->placeholder('—'),
                IconColumn::make('is_default')->label(__('billing_panel.tax_rates.is_default'))->boolean(),
            ])
            ->defaultSort('country_code')
            ->recordActions([EditAction::make()->iconButton()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTaxRates::route('/'),
            'create' => CreateTaxRate::route('/create'),
            'edit' => EditTaxRate::route('/{record}/edit'),
        ];
    }
}
