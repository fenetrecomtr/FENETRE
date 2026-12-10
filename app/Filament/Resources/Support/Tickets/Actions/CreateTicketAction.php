<?php

namespace App\Filament\Resources\Support\Tickets\Actions;

use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketPriority;
use App\Enums\Support\TicketType;
use App\Filament\Resources\Support\Tickets\TicketOperation;
use App\Filament\Resources\Support\Tickets\TicketResource;
use App\Filament\Support\PanelUser;
use App\Models\Customer;
use App\Models\Support\SupportCategory;
use App\Models\Support\SupportQueue;
use App\Models\Support\Ticket;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\EmailSanitizer;
use App\Services\Support\TicketService;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

/**
 * Panelden "Yeni Talep": telefon, WhatsApp veya yüz yüze gelen bir isteği ajan kayda geçirir. İstekçi bir
 * müşteriden seçilebilir (ad ve e-posta otomatik dolar) ya da serbest girilir. Talep `TicketService::open`
 * ile açılır; kural, SLA ve atama motorları web formundan gelen talepte olduğu gibi çalışır.
 */
final class CreateTicketAction
{
    /** Ajanın kaydedebileceği kanallar. */
    private const CHANNELS = [TicketChannel::Panel, TicketChannel::Phone, TicketChannel::Whatsapp];

    public static function make(): Action
    {
        return Action::make('createTicket')
            ->label(__('support_panel.actions.new_ticket'))
            ->icon(Heroicon::OutlinedPlus)
            ->modalHeading(__('support_panel.actions.new_ticket'))
            ->modalWidth('3xl')
            ->authorize('create')
            ->schema([
                Grid::make(2)->schema([
                    Select::make('customer_id')
                        ->label(__('support_panel.fields.customer'))
                        ->searchable()
                        ->live()
                        ->getSearchResultsUsing(fn (string $search): array => Customer::query()
                            ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                            ->limit(50)->pluck('name', 'id')->all())
                        ->getOptionLabelUsing(fn ($value): ?string => Customer::query()->find((int) $value)?->name)
                        ->afterStateUpdated(function (?int $state, Set $set): void {
                            $customer = $state !== null ? Customer::query()->find((int) $state) : null;

                            if ($customer !== null) {
                                $set('requester_name', $customer->name);
                                $set('requester_email', $customer->email);
                            }
                        }),
                    Select::make('channel')
                        ->label(__('support_panel.fields.channel'))
                        ->options(collect(self::CHANNELS)->mapWithKeys(fn (TicketChannel $channel): array => [$channel->value => $channel->getLabel()])->all())
                        ->default(TicketChannel::Phone->value)
                        ->required(),
                    TextInput::make('requester_name')->label(__('support_panel.fields.requester_name'))->required()->maxLength(150),
                    TextInput::make('requester_email')->label(__('support_panel.fields.requester_email'))->email()->required()->maxLength(255),
                ]),
                TextInput::make('subject')->label(__('support_panel.fields.subject'))->required()->maxLength(255),
                Grid::make(4)->schema([
                    Select::make('type')->label(__('support_panel.fields.type'))->options(TicketType::class)->default(TicketType::Question->value)->required(),
                    Select::make('priority')->label(__('support_panel.fields.priority'))->options(TicketPriority::class)->placeholder(__('support_panel.fields.automatic')),
                    Select::make('queue_id')
                        ->label(__('support_panel.fields.queue'))
                        ->options(fn (): array => SupportQueue::query()->where('is_active', true)->orderBy('sort')->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all())
                        ->placeholder(__('support_panel.fields.automatic')),
                    Select::make('category_id')
                        ->label(__('support_panel.fields.category'))
                        ->options(fn (): array => SupportCategory::query()->where('is_active', true)->orderBy('sort')->get()->mapWithKeys(fn ($model): array => [$model->getKey() => $model->name])->all())
                        ->placeholder('—'),
                ]),
                RichEditor::make('body')
                    ->label(__('support_panel.fields.first_message'))
                    ->toolbarButtons([['bold', 'italic', 'link'], ['bulletList', 'orderedList', 'blockquote']])
                    ->preventFileAttachmentPathTampering()
                    ->required()
                    ->maxLength(20000),
            ])
            ->action(function (array $data, Action $action): void {
                $html = (string) $data['body'];

                $opened = null;
                $ok = TicketOperation::run(function () use ($data, $html, &$opened): void {
                    $opened = app(TicketService::class)->open(new OpenTicketData(
                        subject: $data['subject'],
                        body: app(EmailSanitizer::class)->toPlainText($html),
                        requesterName: $data['requester_name'],
                        requesterEmail: $data['requester_email'],
                        channel: TicketChannel::from(TicketOperation::value($data['channel'])),
                        type: TicketType::from(TicketOperation::value($data['type'])),
                        priority: filled($data['priority'] ?? null) ? TicketPriority::from(TicketOperation::value($data['priority'])) : null,
                        queueId: $data['queue_id'] ?? null,
                        categoryId: $data['category_id'] ?? null,
                        customerId: $data['customer_id'] ?? null,
                        bodyHtml: $html,
                    ), PanelUser::find());
                }, __('support_panel.notifications.ticket_created'));

                if ($ok && $opened instanceof Ticket) {
                    $action->successRedirectUrl(TicketResource::getUrl('view', ['record' => $opened]));
                    $action->success();
                }
            });
    }
}
