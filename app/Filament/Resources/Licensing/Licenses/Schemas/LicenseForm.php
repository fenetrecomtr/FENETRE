<?php

namespace App\Filament\Resources\Licensing\Licenses\Schemas;

use App\Models\Plan;
use App\Services\Licensing\LicenseOptions;
use App\Services\Licensing\Release\ReleaseChannel;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Lisans formu. `key`, `key_hash` ve `key_hint` formda YOKTUR: anahtar yalnızca `LicenseIssuer` ile üretilir.
 * Müşteri lisans oluşturulduktan sonra değiştirilemez.
 */
class LicenseForm
{
    public static function configure(Schema $schema): Schema
    {
        $options = app(LicenseOptions::class);

        return $schema->columns(2)->components([
            Section::make(__('license_panel.sections.assignment'))->columns(1)->schema([
                Select::make('customer_id')
                    ->label(__('license_panel.fields.customer'))
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabledOn('edit'),
                Select::make('plan_id')
                    ->label(__('license_panel.fields.plan'))
                    ->relationship('plan', 'code')
                    ->getOptionLabelFromRecordUsing(fn (Plan $record): string => $record->getTranslation('name', app()->getLocale(), true).' ('.$record->code.')')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->helperText(__('license_panel.help.plan_change')),
            ]),
            Section::make(__('license_panel.sections.terms'))->columns(1)->schema([
                DateTimePicker::make('expires_at')
                    ->label(__('license_panel.fields.expires_at'))
                    ->helperText(__('license_panel.help.expires_at'))
                    ->seconds(false)
                    ->native(false)
                    ->rules(fn (string $operation): array => $operation === 'create' ? ['after:now'] : []),
                TextInput::make('grace_days')
                    ->label(__('license_panel.fields.grace_days'))
                    ->helperText(__('license_panel.help.grace_days'))
                    ->integer()
                    ->minValue(0)
                    ->maxValue(60)
                    ->placeholder((string) $options->defaultGraceDays()),
                TextInput::make('max_activations')
                    ->label(__('license_panel.fields.max_activations'))
                    ->integer()
                    ->required()
                    ->minValue(1)
                    ->maxValue(20)
                    ->default($options->defaultMaxActivations()),
                Select::make('update_channel')
                    ->label(__('license_panel.fields.update_channel'))
                    ->helperText(__('license_panel.help.update_channel'))
                    ->options(ReleaseChannel::class)
                    ->default(ReleaseChannel::Stable->value)
                    ->required()
                    ->selectablePlaceholder(false),
                Textarea::make('notes')->label(__('license_panel.fields.notes'))->maxLength(2000)->rows(3),
            ]),
        ]);
    }
}
