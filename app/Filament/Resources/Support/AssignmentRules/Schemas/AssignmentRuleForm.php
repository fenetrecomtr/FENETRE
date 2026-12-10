<?php

namespace App\Filament\Resources\Support\AssignmentRules\Schemas;

use App\Enums\Support\RuleActionType;
use App\Enums\Support\RuleEvent;
use App\Enums\Support\RuleField;
use App\Enums\Support\RuleOperator;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketStatus;
use App\Enums\Support\TicketType;
use App\Filament\Resources\Support\Tickets\TicketOperation;
use App\Models\Support\SupportCategory;
use App\Models\Support\SupportQueue;
use App\Models\User;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Atama kuralı formu. Koşullar AND ile bağlanır; her satır alan/işleç/değer'dir. Eylem satırında eylem türü
 * seçilince yalnız o türün değer alanı görünür. Beyaz liste doğrulaması kaydetme sırasında `RuleDefinitionValidator` ile yapılır.
 */
class AssignmentRuleForm
{
    /** Eylem satırındaki kullanıcı aramasının döndürdüğü en çok kayıt. */
    private const OPTION_LIMIT = 50;

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('support_panel.sections.general'))->columns(2)->schema([
                TextInput::make('name')->label(__('support_panel.fields.name'))->required()->maxLength(120),
                Select::make('event')->label(__('support_panel.rules.event'))->options(RuleEvent::class)->default(RuleEvent::Created->value)->required(),
                Toggle::make('is_active')->label(__('support_panel.fields.active'))->default(true),
                Toggle::make('stop_on_match')->label(__('support_panel.rules.stop_on_match'))->helperText(__('support_panel.rules.stop_on_match_help')),
            ]),
            Section::make(__('support_panel.rules.conditions'))->description(__('support_panel.rules.conditions_help'))->schema([
                Repeater::make('condition_rows')
                    ->hiddenLabel()
                    ->addActionLabel(__('support_panel.rules.add_condition'))
                    ->maxItems(20)
                    ->columns(3)
                    ->schema([
                        Select::make('field')->label(__('support_panel.rules.field'))->options(RuleField::class)->required()->live(),
                        Select::make('operator')->label(__('support_panel.rules.operator'))->options(RuleOperator::class)->required()->live(),
                        TextInput::make('value')
                            ->label(__('support_panel.rules.value'))
                            ->maxLength(500)
                            ->visible(fn (Get $get): bool => self::valueVisible($get('operator'), list: false))
                            ->required(fn (Get $get): bool => self::valueVisible($get('operator'), list: false)),
                        TagsInput::make('values')
                            ->label(__('support_panel.rules.values'))
                            ->visible(fn (Get $get): bool => self::valueVisible($get('operator'), list: true))
                            ->required(fn (Get $get): bool => self::valueVisible($get('operator'), list: true))
                            ->columnSpanFull(),
                    ]),
            ]),
            Section::make(__('support_panel.rules.actions'))->schema([
                Repeater::make('action_rows')
                    ->hiddenLabel()
                    ->addActionLabel(__('support_panel.rules.add_action'))
                    ->minItems(1)
                    ->maxItems(10)
                    ->required()
                    ->columns(2)
                    ->schema([
                        Select::make('type')->label(__('support_panel.rules.action'))->options(RuleActionType::class)->required()->live(),
                        ...self::valueFields(),
                    ]),
            ]),
        ]);
    }

    private static function valueVisible(mixed $operator, bool $list): bool
    {
        $parsed = RuleOperator::tryFrom((string) TicketOperation::value($operator));

        return $parsed !== null && $parsed->needsValue() && $parsed->needsList() === $list;
    }

    /** @return list<Field> */
    private static function valueFields(): array
    {
        $isType = fn (string ...$types): Closure => fn (Get $get): bool => in_array(TicketOperation::value($get('type')), $types, true);

        return [
            Select::make('queue_id')->label(__('support_panel.fields.queue'))->options(fn (): array => SupportQueue::query()->orderBy('sort')->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all())->required($isType('set_queue'))->visible($isType('set_queue')),
            Select::make('priority')->label(__('support_panel.fields.priority'))->options(TicketPriority::class)->required($isType('set_priority'))->visible($isType('set_priority')),
            Select::make('category_id')->label(__('support_panel.fields.category'))->options(fn (): array => SupportCategory::query()->orderBy('sort')->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all())->required($isType('set_category'))->visible($isType('set_category')),
            Select::make('ticket_type')->label(__('support_panel.fields.type'))->options(TicketType::class)->required($isType('set_type'))->visible($isType('set_type')),
            Select::make('status')
                ->label(__('support_panel.fields.status'))
                ->options([TicketStatus::Open->value => TicketStatus::Open->getLabel(), TicketStatus::OnHold->value => TicketStatus::OnHold->getLabel()])
                ->required($isType('set_status'))
                ->visible($isType('set_status')),
            Select::make('user_id')
                ->label(__('support_panel.fields.assignee'))
                ->searchable()
                ->getSearchResultsUsing(fn (string $search): array => User::query()
                    ->where('is_active', true)
                    ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->orderBy('name')
                    ->limit(self::OPTION_LIMIT)
                    ->pluck('name', 'id')
                    ->all())
                ->getOptionLabelUsing(fn ($value): ?string => User::query()->whereKey($value)->value('name'))
                ->required($isType('assign_user', 'add_follower'))
                ->visible($isType('assign_user', 'add_follower')),
            TagsInput::make('tags')->label(__('support_panel.fields.tags'))->required($isType('add_tags'))->visible($isType('add_tags')),
            Toggle::make('flag')->label(__('support_panel.rules.send_acknowledgement'))->default(true)->visible($isType('send_acknowledgement')),
            Textarea::make('note')->label(__('support_panel.rules.note'))->rows(2)->maxLength(2000)->required($isType('add_note'))->visible($isType('add_note'))->columnSpanFull(),
        ];
    }
}
