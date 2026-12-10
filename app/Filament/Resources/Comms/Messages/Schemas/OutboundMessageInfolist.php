<?php

namespace App\Filament\Resources\Comms\Messages\Schemas;

use App\Enums\Comms\MessageStatus;
use App\Enums\Comms\NotificationCategory;
use App\Enums\Comms\NotificationSeverity;
use App\Filament\Resources\Comms\Messages\Tables\OutboundMessagesTable;
use App\Models\Comms\OutboundMessage;
use App\Services\Comms\Transport\SmsFailure;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

/** Gönderim kaydı ayrıntısı: özet, içerik (sandbox önizleme) ve olay zaman çizelgesi. */
class OutboundMessageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('comms_panel.messages.sections.summary'))->columns(3)->schema([
                TextEntry::make('event')->label(__('comms_panel.messages.fields.event'))
                    ->formatStateUsing(fn (string $state, OutboundMessage $record): string => $record->eventEnum()?->label() ?? $state),
                TextEntry::make('channel')->label(__('comms_panel.messages.fields.channel'))->badge()
                    ->formatStateUsing(fn ($state): string => $state->label()),
                TextEntry::make('status')->label(__('comms_panel.messages.fields.status'))->badge()
                    ->formatStateUsing(fn (MessageStatus $state): string => $state->label())
                    ->color(fn (MessageStatus $state): string => OutboundMessagesTable::statusColor($state)),
                TextEntry::make('recipient')->label(__('comms_panel.messages.fields.recipient'))
                    ->state(fn (OutboundMessage $record): string => $record->maskedRecipient())
                    ->fontFamily(FontFamily::Mono),
                TextEntry::make('category')->label(__('comms_panel.messages.fields.category'))->badge()->color('gray')
                    ->formatStateUsing(fn (NotificationCategory $state): string => $state->label()),
                TextEntry::make('severity')->label(__('comms_panel.messages.fields.severity'))->badge()
                    ->formatStateUsing(fn (NotificationSeverity $state): string => __('comms.severities.'.$state->value)),
                TextEntry::make('driver')->label(__('comms_panel.messages.fields.driver'))->placeholder('—'),
                TextEntry::make('attempts')->label(__('comms_panel.messages.fields.attempts')),
                TextEntry::make('locale')->label(__('comms_panel.messages.fields.locale'))
                    ->formatStateUsing(fn (string $state): string => config('locales.supported')[$state] ?? $state),
                TextEntry::make('provider_message_id')->label(__('comms_panel.messages.fields.provider_message_id'))->fontFamily(FontFamily::Mono)->placeholder('—')->copyable(),
                TextEntry::make('template_version')->label(__('comms_panel.messages.fields.template_version'))->placeholder('—'),
                IconEntry::make('is_test')->label(__('comms_panel.messages.fields.is_test'))->boolean(),
                TextEntry::make('created_at')->label(__('comms_panel.messages.fields.created_at'))->dateTime(),
                TextEntry::make('last_error')->label(__('comms_panel.messages.fields.last_error'))->formatStateUsing(fn (?string $state): ?string => SmsFailure::describe($state))->placeholder('—')->columnSpan(2),
            ]),
            Section::make(__('comms_panel.messages.sections.content'))->schema([
                ViewEntry::make('content')->hiddenLabel()->view('filament.comms.message-content')->state(fn (OutboundMessage $record): OutboundMessage => $record),
            ]),
            Section::make(__('comms_panel.messages.sections.timeline'))->schema([
                ViewEntry::make('timeline')->hiddenLabel()->view('filament.comms.message-timeline')->state(fn (OutboundMessage $record): OutboundMessage => $record),
            ]),
        ]);
    }
}
