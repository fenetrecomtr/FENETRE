<?php

namespace App\Filament\Resources\Billing\WebhookEvents;

use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentEventStatus;
use App\Filament\Resources\Billing\Concerns\InSystemNavigationGroup;
use App\Filament\Resources\Billing\Concerns\IsReadOnlyResource;
use App\Filament\Resources\Billing\WebhookEvents\Pages\ListPaymentEvents;
use App\Filament\Resources\Billing\WebhookEvents\Pages\ViewPaymentEvent;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Billing\PaymentEvent;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Sistem: Ödeme Olayları (sağlayıcı webhook kayıtları). Salt okunur; ham içerik panelde gösterilmez
 * (yalnız özet değeri), başarısız olay "Yeniden İşle" ile (kritik) tekrar denenir.
 */
class PaymentEventResource extends Resource
{
    use InSystemNavigationGroup, IsReadOnlyResource, UsesReadableRouteKey;

    protected static ?string $model = PaymentEvent::class;

    protected static ?string $recordTitleAttribute = 'provider_event_id';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static ?int $navigationSort = 70;

    public static function getModelLabel(): string
    {
        return __('billing_panel.events.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('billing_panel.events.plural');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('billing_panel.events.model'))->icon(Heroicon::OutlinedBolt)->columns(3)->schema([
                TextEntry::make('gateway')->label(__('billing_panel.fields.gateway'))->badge()->color('gray'),
                TextEntry::make('event_type')->label(__('billing_panel.fields.type'))->fontFamily(FontFamily::Mono),
                TextEntry::make('status')->label(__('billing_panel.fields.status'))->badge(),
                TextEntry::make('provider_event_id')->label(__('billing_panel.events.provider_event'))->fontFamily(FontFamily::Mono)->copyable(),
                TextEntry::make('attempts')->label(__('billing_panel.events.attempts')),
                TextEntry::make('payload_hash')->label(__('billing_panel.events.payload_hash'))->fontFamily(FontFamily::Mono)->limit(16),
                TextEntry::make('received_at')->label(__('billing_panel.events.received_at'))->dateTime(),
                TextEntry::make('processed_at')->label(__('billing_panel.fields.processed_at'))->dateTime()->placeholder('—'),
                TextEntry::make('error')->label(__('billing_panel.events.error'))->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('gateway')->label(__('billing_panel.fields.gateway'))->badge()->color('gray'),
                TextColumn::make('event_type')->label(__('billing_panel.fields.type'))->fontFamily(FontFamily::Mono)->searchable(),
                TextColumn::make('status')->label(__('billing_panel.fields.status'))->badge()->sortable(),
                TextColumn::make('attempts')->label(__('billing_panel.events.attempts'))->alignEnd(),
                TextColumn::make('received_at')->label(__('billing_panel.events.received_at'))->dateTime()->sortable(),
                TextColumn::make('error')->label(__('billing_panel.events.error'))->limit(60)->placeholder('—')->toggleable(),
            ])
            ->defaultSort('received_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('billing_panel.fields.status'))->options(PaymentEventStatus::class)->multiple(),
                SelectFilter::make('gateway')->label(__('billing_panel.fields.gateway'))->options(GatewayKey::class),
            ])
            ->recordActions([ViewAction::make()->iconButton()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentEvents::route('/'),
            'view' => ViewPaymentEvent::route('/{record}'),
        ];
    }
}
