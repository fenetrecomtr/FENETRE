<?php

namespace App\Filament\Resources\Support\SlaPolicies\Schemas;

use App\Enums\Support\TicketPriority;
use App\Models\Support\SupportSlaPolicy;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * SLA politikası formu. Hedef tablosu sabit dört satırdır (her öncelik için bir satır; eklenemez, silinemez);
 * süreler dakikadır. İş saati anahtarı açıkken süreler yalnız çalışma saatlerinde ilerler.
 */
class SupportSlaPolicyForm
{
    /** Bir hedef için kabul edilen en uzun süre (dakika): 365 gün. */
    private const MAX_MINUTES = 525600;

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('support_panel.sections.general'))->columns(2)->schema([
                TextInput::make('name')->label(__('support_panel.fields.name'))->required()->maxLength(120),
                Select::make('plan_id')->label(__('support_panel.fields.plan'))->relationship('plan', 'code')->searchable()->preload()->unique(ignoreRecord: true)->placeholder(__('support_panel.sla_policies.all_plans')),
                Toggle::make('use_business_hours')->label(__('support_panel.sla_policies.business_hours'))->helperText(__('support_panel.sla_policies.business_hours_help'))->default(true),
                TextInput::make('warning_percent')
                    ->label(__('support_panel.sla_policies.warning_percent'))
                    ->helperText(__('support_panel.sla_policies.warning_percent_help'))
                    ->numeric()->integer()->minValue(1)->maxValue(99)->default(80)->suffix('%')->required(),
                Toggle::make('is_active')->label(__('support_panel.fields.active'))->default(true)->disabled(fn (?SupportSlaPolicy $record): bool => (bool) $record?->is_default),
            ]),
            Section::make(__('support_panel.sla_policies.targets'))->description(__('support_panel.sla_policies.targets_help'))->schema([
                Repeater::make('targets')
                    ->relationship('targets')
                    ->hiddenLabel()
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->default(fn (): array => collect(TicketPriority::cases())->map(fn (TicketPriority $priority): array => [
                        'priority' => $priority->value,
                        'first_response_minutes' => null,
                        'resolution_minutes' => null,
                    ])->all())
                    ->columns(3)
                    ->itemLabel(fn (array $state): ?string => TicketPriority::tryFrom((string) ($state['priority'] ?? ''))?->getLabel())
                    ->schema([
                        Hidden::make('priority')->required(),
                        TextInput::make('first_response_minutes')->label(__('support_panel.sla.first_response'))->numeric()->integer()->minValue(1)->maxValue(self::MAX_MINUTES)->required()->suffix(__('support_panel.duration.minute_long')),
                        TextInput::make('resolution_minutes')->label(__('support_panel.sla.resolution'))->numeric()->integer()->minValue(1)->maxValue(self::MAX_MINUTES)->required()->gte('first_response_minutes')->suffix(__('support_panel.duration.minute_long')),
                    ]),
            ]),
        ]);
    }
}
