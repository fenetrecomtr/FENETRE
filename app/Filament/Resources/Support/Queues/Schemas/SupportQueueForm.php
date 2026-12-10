<?php

namespace App\Filament\Resources\Support\Queues\Schemas;

use App\Enums\Support\AssignmentStrategy;
use App\Filament\Support\TranslatableForm;
use App\Models\Support\SupportQueue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Kuyruk formu: çok dilli ad/açıklama, atama stratejisi, SLA, sorumlu, yükseltme kuyruğu ve gönderen kimliği. */
class SupportQueueForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('support_panel.sections.general'))->columns(2)->schema([
                TranslatableForm::tabs(
                    ['name' => 'text', 'description' => 'textarea'],
                    ['name' => __('support_panel.fields.name'), 'description' => __('support_panel.fields.description')],
                )->columnSpanFull(),
                TextInput::make('slug')
                    ->label(__('support_panel.fields.slug'))
                    ->required()
                    ->maxLength(80)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                    ->unique(ignoreRecord: true)
                    ->helperText(__('support_panel.fields.slug_help')),
                Toggle::make('is_active')->label(__('support_panel.fields.active'))->default(true)->inline(false)->disabled(fn (?SupportQueue $record): bool => (bool) $record?->is_default),
            ]),
            Section::make(__('support_panel.sections.routing'))->columns(2)->schema([
                Select::make('assignment_strategy')
                    ->label(__('support_panel.queues.strategy'))
                    ->options(AssignmentStrategy::class)
                    ->default(AssignmentStrategy::Manual->value)
                    ->required(),
                Select::make('sla_policy_id')->label(__('support_panel.fields.sla_policy'))->relationship('slaPolicy', 'name')->searchable()->preload()->placeholder(__('support_panel.queues.default_policy')),
                Select::make('manager_id')->label(__('support_panel.queues.manager'))->relationship('manager', 'name', fn ($query) => $query->where('is_active', true))->searchable()->preload()->placeholder('—'),
                Select::make('escalation_queue_id')
                    ->label(__('support_panel.queues.escalation_queue'))
                    ->relationship('escalationQueue', 'name', fn ($query, ?SupportQueue $record) => $query->when($record, fn ($q) => $q->whereKeyNot($record->getKey())))
                    ->getOptionLabelFromRecordUsing(fn (SupportQueue $queue): string => $queue->name)
                    ->placeholder('—'),
                TextInput::make('sort')->label(__('support_panel.fields.sort'))->numeric()->integer()->minValue(0)->maxValue(65535)->default(0),
            ]),
            Section::make(__('support_panel.queues.sender'))->columns(2)->schema([
                TextInput::make('reply_from_name')->label(__('support_panel.queues.reply_from_name'))->maxLength(150),
                TextInput::make('reply_from_address')->label(__('support_panel.queues.reply_from_address'))->email()->maxLength(255),
            ]),
        ]);
    }
}
