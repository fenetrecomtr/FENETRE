<?php

namespace App\Filament\Resources\Support\Tickets\Schemas;

use App\Auth\Permission;
use App\Enums\Support\SlaBreachState;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Support\PanelUser;
use App\Models\Customer;
use App\Models\Support\Ticket;
use App\Services\Support\ContextResolver;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;

/**
 * Talep ekranının bağlam paneli: istekçi, müşteri, lisans, kurulum, SLA, son ödemeler ve ilgili talepler.
 * İlgili izin yoksa bölüm hiç oluşturulmaz (DOM'a girmez); lisans anahtarının tam değeri hiçbir yerde yoktur,
 * yalnız ipucu (`key_hint`) gösterilir.
 */
class TicketInfolist
{
    /** Bağlam panelinde listelenen ilgili talep ve ödeme sayısı. */
    private const RELATED_LIMIT = 5;

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('support_panel.sections.requester'))->compact()->schema([
                TextEntry::make('requester_name')->label(__('support_panel.fields.requester_name')),
                TextEntry::make('requester_email')->label(__('support_panel.fields.requester_email'))->copyable(),
                TextEntry::make('requester_locale')->label(__('support_panel.fields.locale'))->badge()->placeholder('—'),
                TextEntry::make('unverified')
                    ->hiddenLabel()
                    ->state(__('support_panel.context.sender_unverified'))
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color('danger')
                    ->visible(fn (Ticket $record): bool => ! $record->sender_verified),
                TextEntry::make('suggested_customer')
                    ->label(__('support_panel.context.suggested_match'))
                    ->helperText(__('support_panel.context.suggested_match_help'))
                    ->state(fn (Ticket $record): ?string => self::suggestedCustomer($record))
                    ->visible(fn (Ticket $record): bool => $record->customer_id === null && ! $record->sender_verified && self::suggestedCustomer($record) !== null),
                TextEntry::make('unlinked')
                    ->hiddenLabel()
                    ->state(__('support_panel.context.not_linked'))
                    ->color('warning')
                    ->visible(fn (Ticket $record): bool => $record->customer_id === null),
            ]),
            self::customer(),
            self::license(),
            self::installation(),
            self::sla(),
            self::payments(),
            Section::make(__('support_panel.sections.related'))->compact()->collapsed()->schema([
                TextEntry::make('related')
                    ->hiddenLabel()
                    ->listWithLineBreaks()
                    ->state(fn (Ticket $record): array => self::relatedTickets($record))
                    ->placeholder('—'),
            ]),
            Section::make(__('support_panel.sections.meta'))->compact()->collapsed()->schema([
                TextEntry::make('tags.name')->label(__('support_panel.fields.tags'))->badge()->placeholder('—'),
                TextEntry::make('followers')
                    ->label(__('support_panel.fields.followers'))
                    ->listWithLineBreaks()
                    ->state(fn (Ticket $record): array => $record->followers->map(fn ($follower): string => $follower->email ?? ($follower->user_id !== null ? $follower->user->name : '—'))->all())
                    ->placeholder('—'),
                TextEntry::make('channel')->label(__('support_panel.fields.channel'))->state(fn (Ticket $record): string => $record->channel->getLabel()),
                TextEntry::make('type')->label(__('support_panel.fields.type'))->state(fn (Ticket $record): string => $record->type->getLabel()),
                TextEntry::make('category.name')->label(__('support_panel.fields.category'))->placeholder('—'),
                TextEntry::make('queue.name')->label(__('support_panel.fields.queue')),
                TextEntry::make('created_at')->label(__('support_panel.fields.created_at'))->dateTime(),
                TextEntry::make('public_id')->label(__('support_panel.fields.public_id'))->fontFamily(FontFamily::Mono)->copyable(),
            ]),
        ]);
    }

    private static function customer(): Section
    {
        return Section::make(__('support_panel.sections.customer'))
            ->compact()
            ->visible(fn (Ticket $record): bool => $record->customer !== null && (bool) PanelUser::find()?->hasPermission(Permission::CustomersView))
            ->schema([
                TextEntry::make('customer.name')
                    ->label(__('support_panel.fields.customer'))
                    ->url(fn (Ticket $record): ?string => $record->customer !== null && Gate::allows('view', $record->customer)
                        ? CustomerResource::getUrl('view', ['record' => $record->customer])
                        : null),
                TextEntry::make('customer.type')->label(__('support_panel.fields.type'))->badge(),
                TextEntry::make('contact.name')->label(__('support_panel.fields.contact'))->placeholder('—'),
                TextEntry::make('customer_tickets')
                    ->label(__('support_panel.context.open_tickets'))
                    ->state(fn (Ticket $record): int => Ticket::query()->open()->where('customer_id', $record->customer_id)->count()),
            ]);
    }

    private static function license(): Section
    {
        return Section::make(__('support_panel.sections.license'))
            ->compact()
            ->visible(fn (Ticket $record): bool => $record->relationLoaded('license') && $record->getRelation('license') !== null && (bool) PanelUser::find()?->hasPermission(Permission::LicensesView))
            ->schema([
                TextEntry::make('license.status')->label(__('support_panel.fields.status'))->badge(),
                TextEntry::make('license.plan.name')->label(__('support_panel.fields.plan'))->placeholder('—'),
                TextEntry::make('license.expires_at')->label(__('support_panel.fields.expires_at'))->date()->placeholder(__('support_panel.context.no_expiry')),
                TextEntry::make('license.key_hint')->label(__('support_panel.fields.key_hint'))->fontFamily(FontFamily::Mono)->placeholder('—'),
            ]);
    }

    private static function installation(): Section
    {
        return Section::make(__('support_panel.sections.installation'))
            ->compact()
            ->visible(fn (Ticket $record): bool => $record->installation !== null || filled($record->reported_domain) || filled($record->reported_version))
            ->schema([
                TextEntry::make('installation.label')->label(__('support_panel.fields.installation'))->placeholder('—'),
                TextEntry::make('reported_domain')->label(__('support_panel.fields.domain'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('reported_version')->label(__('support_panel.fields.version'))->fontFamily(FontFamily::Mono)->placeholder('—'),
            ]);
    }

    private static function sla(): Section
    {
        return Section::make(__('support_panel.sections.sla'))
            ->compact()
            ->schema([
                TextEntry::make('slaPolicy.name')->label(__('support_panel.fields.sla_policy'))->placeholder('—'),
                TextEntry::make('first_response_due_at')
                    ->label(__('support_panel.sla.first_response'))
                    ->dateTime()
                    ->placeholder('—')
                    ->helperText(fn (Ticket $record): ?string => $record->first_responded_at ? Lang::string('support_panel.sla.responded_at', ['time' => $record->first_responded_at->timezone(FilamentTimezone::get())->isoFormat('L LT')]) : null),
                TextEntry::make('resolution_due_at')->label(__('support_panel.sla.resolution'))->dateTime()->placeholder('—'),
                TextEntry::make('sla_state')
                    ->label(__('support_panel.fields.status'))
                    ->badge()
                    ->state(fn (Ticket $record): SlaBreachState => $record->breachState()),
            ]);
    }

    private static function payments(): Section
    {
        return Section::make(__('support_panel.sections.payments'))
            ->compact()
            ->collapsed()
            ->visible(fn (Ticket $record): bool => $record->customer_id !== null && (bool) PanelUser::find()?->hasPermission(Permission::PaymentsView))
            ->schema([
                TextEntry::make('recent_payments')
                    ->hiddenLabel()
                    ->listWithLineBreaks()
                    ->state(fn (Ticket $record): array => $record->customer?->payments()->latest('id')->limit(self::RELATED_LIMIT)->get()
                        ->map(fn ($payment): string => $payment->money()->format(app()->getLocale()).' · '.$payment->status->getLabel())
                        ->all() ?? [])
                    ->placeholder('—'),
            ]);
    }

    /** Doğrulanmamış istekçi e-postasıyla tek ve kesin eşleşen müşterinin adı (otomatik bağlanmaz; ajan elle bağlar). */
    private static function suggestedCustomer(Ticket $ticket): ?string
    {
        if (! PanelUser::find()?->hasPermission(Permission::CustomersView)) {
            return null;
        }

        $id = app(ContextResolver::class)->fromEmail($ticket->requester_email)['customer_id'];

        return $id === null ? null : Customer::query()->whereKey($id)->value('name');
    }

    /** @return list<string> */
    private static function relatedTickets(Ticket $ticket): array
    {
        return array_values(Ticket::query()
            ->whereKeyNot($ticket->getKey())
            ->where(fn ($query) => $query
                ->where('requester_email', $ticket->requester_email)
                ->when($ticket->customer_id, fn ($q) => $q->orWhere('customer_id', $ticket->customer_id)))
            ->latest('last_activity_at')
            ->limit(self::RELATED_LIMIT)
            ->get(['ticket_no', 'subject', 'status'])
            ->map(fn (Ticket $related): string => $related->ticket_no.' · '.$related->status->getLabel().' · '.mb_strimwidth($related->subject, 0, 40, '…'))
            ->all());
    }
}
