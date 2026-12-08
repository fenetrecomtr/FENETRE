<?php

namespace App\Filament\Resources\Billing\Disputes;

use App\Enums\Billing\DisputeStatus;
use App\Enums\Billing\GatewayKey;
use App\Filament\Resources\Billing\Concerns\InBillingNavigationGroup;
use App\Filament\Resources\Billing\Concerns\IsReadOnlyResource;
use App\Filament\Resources\Billing\Disputes\Pages\ListPaymentDisputes;
use App\Filament\Resources\Billing\Disputes\Pages\ViewPaymentDispute;
use App\Filament\Resources\Billing\Payments\PaymentResource;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Billing\PaymentDispute;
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
use Illuminate\Database\Eloquent\Builder;

/**
 * Faturalama: Anlaşmazlıklar (ödeme itirazları / chargeback). Durum ve tutar yalnız sağlayıcı olaylarıyla değişir;
 * panelde yalnız yönetici notu eklenir.
 */
class PaymentDisputeResource extends Resource
{
    use InBillingNavigationGroup, IsReadOnlyResource, UsesReadableRouteKey;

    protected static ?string $model = PaymentDispute::class;

    protected static ?string $recordTitleAttribute = 'public_id';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 70;

    public static function getModelLabel(): string
    {
        return __('billing_panel.disputes.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('billing_panel.disputes.plural');
    }

    /** Yanıt bekleyen itiraz sayısı. */
    public static function getNavigationBadge(): ?string
    {
        $count = PaymentDispute::query()->where('status', DisputeStatus::NeedsResponse->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['payment.order.customer']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('billing_panel.disputes.model'))->icon(Heroicon::OutlinedExclamationTriangle)->columns(3)->schema([
                TextEntry::make('public_id')->label(__('billing_panel.fields.reference'))->fontFamily(FontFamily::Mono)->copyable(),
                TextEntry::make('status')->label(__('billing_panel.fields.status'))->badge(),
                TextEntry::make('gateway')->label(__('billing_panel.fields.gateway'))->badge()->color('gray'),
                MoneyDisplay::entry('amount', __('billing_panel.fields.amount'))->weight('bold'),
                MoneyDisplay::entry('fee_amount', __('billing_panel.fields.fee_amount'))->placeholder('—'),
                TextEntry::make('reason')->label(__('billing_panel.fields.reason'))->placeholder('—'),
                TextEntry::make('payment.order.customer.name')->label(__('billing_panel.fields.customer'))->placeholder('—'),
                TextEntry::make('payment.public_id')->label(__('billing_panel.payments.model'))->fontFamily(FontFamily::Mono)->limit(10)
                    ->url(fn (PaymentDispute $record): ?string => $record->payment !== null ? PaymentResource::getUrl('view', ['record' => $record->payment]) : null),
                TextEntry::make('opened_at')->label(__('billing_panel.fields.opened_at'))->dateTime(),
                TextEntry::make('closed_at')->label(__('billing_panel.fields.closed_at'))->dateTime()->placeholder('—'),
                TextEntry::make('note')->label(__('billing_panel.fields.notes'))->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('payment.order.customer.name')->label(__('billing_panel.fields.customer'))->placeholder('—'),
                MoneyDisplay::column('amount', __('billing_panel.fields.amount')),
                TextColumn::make('status')->label(__('billing_panel.fields.status'))->badge()->sortable(),
                TextColumn::make('gateway')->label(__('billing_panel.fields.gateway'))->badge()->color('gray'),
                TextColumn::make('opened_at')->label(__('billing_panel.fields.opened_at'))->dateTime()->sortable(),
                TextColumn::make('closed_at')->label(__('billing_panel.fields.closed_at'))->dateTime()->placeholder('—')->toggleable(),
            ])
            ->defaultSort('opened_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('billing_panel.fields.status'))->options(DisputeStatus::class)->multiple(),
                SelectFilter::make('gateway')->label(__('billing_panel.fields.gateway'))->options(GatewayKey::class),
            ])
            ->recordActions([ViewAction::make()->iconButton()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentDisputes::route('/'),
            'view' => ViewPaymentDispute::route('/{record}'),
        ];
    }
}
