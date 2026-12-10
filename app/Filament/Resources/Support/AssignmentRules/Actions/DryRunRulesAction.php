<?php

namespace App\Filament\Resources\Support\AssignmentRules\Actions;

use App\Enums\Support\RuleEvent;
use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketType;
use App\Filament\Resources\Support\Tickets\TicketOperation;
use App\Models\Support\AssignmentRule;
use App\Models\Support\Ticket;
use App\Services\Support\Rules\RuleContext;
use App\Services\Support\Rules\RuleEngine;
use App\Services\Support\Sla\BusinessHoursProvider;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * "Kuralları Dene": örnek talep verisiyle kural motorunu yan etkisiz çalıştırır. Hiçbir kayıt oluşturulmaz
 * ya da değiştirilmez; yalnız hangi kuralların eşleştiği ve sonucun ne olacağı gösterilir.
 */
final class DryRunRulesAction
{
    public static function make(): Action
    {
        return Action::make('dryRun')
            ->label(__('support_panel.rules.dry_run'))
            ->icon(Heroicon::OutlinedBeaker)
            ->color('gray')
            ->modalHeading(__('support_panel.rules.dry_run'))
            ->modalDescription(__('support_panel.rules.dry_run_help'))
            ->modalSubmitActionLabel(__('support_panel.rules.dry_run_submit'))
            ->schema([
                Select::make('event')->label(__('support_panel.rules.event'))->options(RuleEvent::class)->default(RuleEvent::Created->value)->required(),
                TextInput::make('subject')->label(__('support_panel.fields.subject'))->required()->maxLength(255),
                Textarea::make('body')->label(__('support_panel.fields.first_message'))->rows(3)->maxLength(5000),
                Grid::make(2)->schema([
                    TextInput::make('requester_email')->label(__('support_panel.fields.requester_email'))->email()->required()->maxLength(255),
                    Select::make('channel')->label(__('support_panel.fields.channel'))->options(TicketChannel::class)->default(TicketChannel::Email->value)->required(),
                    Select::make('priority')->label(__('support_panel.fields.priority'))->options(TicketPriority::class)->default(TicketPriority::Normal->value)->required(),
                    Select::make('type')->label(__('support_panel.fields.type'))->options(TicketType::class)->default(TicketType::Question->value)->required(),
                ]),
            ])
            ->action(function (array $data): void {
                $ticket = new Ticket([]);
                $ticket->forceFill([
                    'subject' => $data['subject'],
                    'requester_email' => $data['requester_email'],
                    'channel' => TicketChannel::from(TicketOperation::value($data['channel'])),
                    'priority' => TicketPriority::from(TicketOperation::value($data['priority'])),
                    'type' => TicketType::from(TicketOperation::value($data['type'])),
                ]);

                $context = RuleContext::forTicket($ticket, (string) ($data['body'] ?? ''), app(BusinessHoursProvider::class)->current()->isOpenAt(now()));
                $outcome = app(RuleEngine::class)->evaluate(RuleEvent::from(TicketOperation::value($data['event'])), $context);

                $names = AssignmentRule::query()->whereKey($outcome->matchedRuleIds)->orderBy('position')->pluck('name')->all();

                Notification::make()
                    ->title($names === [] ? __('support_panel.rules.dry_run_none') : trans_choice('support_panel.rules.dry_run_matched', count($names)))
                    // Bildirim gövdesi HTML işler; her ad kaçışlanıp satır sonuyla ayrılır (düz "\n" tek satıra yapışırdı).
                    ->body($names === [] ? null : new HtmlString(implode('<br>', array_map(e(...), $names))))
                    ->color($names === [] ? 'gray' : 'success')
                    ->persistent()
                    ->send();
            });
    }
}
