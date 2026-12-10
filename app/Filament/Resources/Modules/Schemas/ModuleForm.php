<?php

namespace App\Filament\Resources\Modules\Schemas;

use App\Filament\Support\TranslatableForm;
use App\Models\Module;
use App\Services\Licensing\ModuleKeyRules;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Module formu: tanım, 5 dilli ad/açıklama ve ilişkiler. */
class ModuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('catalog.fields.translations'))
                ->description(__('catalog.fields.translations_hint', ['language' => config('locales.supported')[config('locales.default')]]))
                ->schema([
                    TranslatableForm::tabs(
                        ['name' => 'text', 'description' => 'textarea'],
                        ['name' => __('catalog.fields.name'), 'description' => __('catalog.fields.description')],
                    ),
                ]),
            Section::make(__('catalog.fields.key'))->columns(2)->schema([
                TextInput::make('key')
                    ->label(__('catalog.fields.key'))
                    ->required()
                    ->rules(ModuleKeyRules::rules())
                    ->helperText(__('license_panel.help.module_key'))
                    ->disabled(fn (?Module $record): bool => ModuleKeyRules::isInUse($record))
                    ->maxLength(50)
                    ->unique(ignoreRecord: true)
                    ->extraInputAttributes(['class' => 'font-mono']),
                TextInput::make('sort_order')
                    ->label(__('catalog.fields.sort_order'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                Toggle::make('is_active')->label(__('catalog.fields.is_active'))->default(true),
                Toggle::make('is_purchasable')
                    ->label(__('billing_panel.catalog.is_purchasable'))
                    ->helperText(__('billing_panel.catalog.is_purchasable_hint'))
                    ->default(true),
                TextInput::make('trial_days')
                    ->label(__('billing_panel.catalog.trial_days'))
                    ->helperText(__('billing_panel.catalog.trial_days_hint'))
                    ->integer()
                    ->minValue(0)
                    ->maxValue(365)
                    ->default(0)
                    ->required()
                    ->suffix(__('billing_panel.catalog.days')),

                Select::make('plans')
                    ->label(__('catalog.fields.plans'))
                    ->relationship('plans', 'code')
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->columnSpanFull(),
            ]),
        ]);
    }
}
