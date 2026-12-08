<?php

namespace App\Filament\Resources\Billing\Refunds;

use App\Enums\Billing\RefundReason;
use App\Enums\Billing\RefundStatus;
use App\Enums\Currency;
use App\Filament\Resources\Billing\Concerns\InBillingNavigationGroup;
use App\Filament\Resources\Billing\Concerns\IsReadOnlyResource;
use App\Filament\Resources\Billing\Invoices\InvoiceResource;
use App\Filament\Resources\Billing\Orders\OrderResource;
use App\Filament\Resources\Billing\Payments\PaymentResource;
use App\Filament\Resources\Billing\Refunds\Pages\ListRefunds;
use App\Filament\Resources\Billing\Refunds\Pages\ViewRefund;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Billing\Refund;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\IconEntry;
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

/** Faturalama: İadeler (salt okunur). İade, ödeme ekranındaki "İade Et" eylemiyle başlatılır. */
class RefundResource extends Resource
{
    use InBillingNavigationGroup, IsReadOnlyResource, UsesReadableRouteKey;

    protected static ?string $model = Refund::class;

    protected static ?string $recordTitleAttribute = 'public_id';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

    protected static ?int $navigationSort = 60;

    public static function getModelLabel(): string
    {
        return __('billing_panel.refunds.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('billing_panel.refunds.plural');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['payment', 'order.customer', 'creditNote']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('billing_panel.refunds.model'))->icon(Heroicon::OutlinedArrowUturnLeft)->columns(3)->schema([
                TextEntry::make('public_id')->label(__('billing_panel.fields.reference'))->fontFamily(FontFamily::Mono)->copyable(),
                TextEntry::make('status')->label(__('billing_panel.fields.status'))->badge(),
                TextEntry::make('reason')->label(__('billing_panel.fields.reason'))->badge(),
                MoneyDisplay::entry('amount', __('billing_panel.fields.amount'))->weight('bold'),
                TextEntry::make('order.number')->label(__('billing_panel.fields.order'))->fontFamily(FontFamily::Mono)
                    ->url(fn (Refund $record): ?string => $record->order !== null ? OrderResource::getUrl('view', ['record' => $record->order]) : null),
                TextEntry::make('payment.public_id')->label(__('billing_panel.payments.model'))->fontFamily(FontFamily::Mono)->limit(10)
                    ->url(fn (Refund $record): ?string => $record->payment !== null ? PaymentResource::getUrl('view', ['record' => $record->payment]) : null),
                TextEntry::make('creditNote.number')->label(__('billing_panel.fields.credit_note'))->fontFamily(FontFamily::Mono)->placeholder('—')
                    ->url(fn (Refund $record): ?string => $record->creditNote !== null ? InvoiceResource::getUrl('view', ['record' => $record->creditNote]) : null),
                IconEntry::make('revoke_entitlements')->label(__('billing_panel.payments.actions.revoke_entitlements'))->boolean(),
                TextEntry::make('processed_at')->label(__('billing_panel.fields.processed_at'))->dateTime()->placeholder('—'),
                TextEntry::make('note')->label(__('billing_panel.fields.notes'))->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order.number')->label(__('billing_panel.fields.order'))->fontFamily(FontFamily::Mono)->searchable(),
                TextColumn::make('order.customer.name')->label(__('billing_panel.fields.customer')),
                MoneyDisplay::column('amount', __('billing_panel.fields.amount')),
                TextColumn::make('reason')->label(__('billing_panel.fields.reason'))->badge()->color('gray'),
                TextColumn::make('status')->label(__('billing_panel.fields.status'))->badge()->sortable(),
                TextColumn::make('creditNote.number')->label(__('billing_panel.fields.credit_note'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextColumn::make('processed_at')->label(__('billing_panel.fields.processed_at'))->dateTime()->sortable()->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('billing_panel.fields.status'))->options(RefundStatus::class),
                SelectFilter::make('reason')->label(__('billing_panel.fields.reason'))->options(RefundReason::class),
                SelectFilter::make('currency')->label(__('billing_panel.fields.currency'))->options(Currency::class),
            ])
            ->recordActions([ViewAction::make()->iconButton()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRefunds::route('/'),
            'view' => ViewRefund::route('/{record}'),
        ];
    }
}
