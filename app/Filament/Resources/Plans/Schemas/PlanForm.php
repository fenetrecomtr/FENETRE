<?php

namespace App\Filament\Resources\Plans\Schemas;

use App\Filament\Support\TranslatableForm;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Plan formu: tanım, 5 dilli ad/açıklama ve ilişkiler. */
class PlanForm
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
            Section::make(__('catalog.fields.code'))->columns(2)->schema([
                TextInput::make('code')
                    ->label(__('catalog.fields.code'))
                    ->required()
                    ->alphaDash()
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
                Toggle::make('is_featured')->label(__('catalog.fields.is_featured')),
                Select::make('modules')
                    ->label(__('catalog.fields.modules'))
                    ->relationship('modules', 'key')
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->columnSpanFull(),
            ]),
        ]);
    }
}
