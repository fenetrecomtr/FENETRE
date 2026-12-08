<?php

namespace App\Filament\Resources\Monitoring\Components\Schemas;

use App\Enums\Monitoring\HealthState;
use App\Filament\Support\TranslatableForm;
use App\Models\Monitoring\Component;
use App\Services\Monitoring\Status\Checks\ComponentCheckRegistry;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/** Bileşen formu: çok dilli ad/açıklama, grup, sıra, iç denetim ve elle durum. */
class ComponentForm
{
    /** Elle seçilebilen durumlar: sağlıklı, yavaşlama, kesinti ve bakım. */
    private const OVERRIDES = [HealthState::Up, HealthState::Degraded, HealthState::Down, HealthState::Maintenance];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('monitoring_status.panel.components.sections.content'))->icon(Heroicon::OutlinedGlobeAlt)->schema([
                TranslatableForm::tabs(
                    ['name' => 'text', 'description' => 'textarea'],
                    ['name' => __('monitoring_status.panel.components.fields.name'), 'description' => __('monitoring_status.panel.components.fields.description')],
                ),
            ]),
            Section::make(__('monitoring_status.panel.components.sections.behavior'))->icon(Heroicon::OutlinedAdjustmentsHorizontal)->columns(2)->schema([
                TextInput::make('key')
                    ->label(__('monitoring_status.panel.components.fields.key'))
                    ->helperText(__('monitoring_status.panel.components.help.key'))
                    ->required()
                    ->maxLength(40)
                    ->regex('/^[a-z][a-z0-9_]*$/')
                    ->rule(fn (?Component $record) => Rule::unique('monitoring_components', 'key')->ignore($record?->getKey())),
                TextInput::make('group_key')
                    ->label(__('monitoring_status.panel.components.fields.group_key'))
                    ->helperText(__('monitoring_status.panel.components.help.group_key'))
                    ->required()
                    ->maxLength(40)
                    ->regex('/^[a-z][a-z0-9_]*$/')
                    ->default('platform'),
                TextInput::make('sort')
                    ->label(__('monitoring_status.panel.components.fields.sort'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(65535)
                    ->default(0)
                    ->required(),
                Select::make('check_class')
                    ->label(__('monitoring_status.panel.components.fields.check_class'))
                    ->helperText(__('monitoring_status.panel.components.help.check_class'))
                    ->options(fn (): array => app(ComponentCheckRegistry::class)->options())
                    ->in(fn (): array => array_keys(app(ComponentCheckRegistry::class)->options()))
                    ->placeholder(__('monitoring_status.panel.components.none')),
                Select::make('status_override')
                    ->label(__('monitoring_status.panel.components.fields.status_override'))
                    ->helperText(__('monitoring_status.panel.components.help.status_override'))
                    ->options(collect(self::OVERRIDES)->mapWithKeys(fn (HealthState $state): array => [$state->value => $state->getLabel()])->all())
                    ->placeholder(__('monitoring_status.panel.components.none')),
                Toggle::make('is_public')
                    ->label(__('monitoring_status.panel.components.fields.is_public'))
                    ->helperText(__('monitoring_status.panel.components.help.is_public'))
                    ->default(true),
            ]),
        ]);
    }
}
