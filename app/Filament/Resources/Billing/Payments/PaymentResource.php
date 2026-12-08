<?php

namespace App\Filament\Resources\Billing\Payments;

use App\Filament\Resources\Billing\Concerns\InBillingNavigationGroup;
use App\Filament\Resources\Billing\Concerns\IsReadOnlyResource;
use App\Filament\Resources\Billing\Payments\Pages\ListPayments;
use App\Filament\Resources\Billing\Payments\Pages\ViewPayment;
use App\Filament\Resources\Billing\Payments\Schemas\PaymentInfolist;
use App\Filament\Resources\Billing\Payments\Tables\PaymentsTable;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Billing\Payment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Faturalama: Ödemeler. Tutar ve durum yalnızca sağlayıcı olaylarıyla değişir; panelde yalnız senkronizasyon,
 * iade ve inceleme kapatma eylemleri vardır. Kart verisi hiçbir yerde tutulmaz (yalnız marka ve son 4 hane).
 */
class PaymentResource extends Resource
{
    use InBillingNavigationGroup, IsReadOnlyResource, UsesReadableRouteKey;

    protected static ?string $model = Payment::class;

    protected static ?string $recordTitleAttribute = 'public_id';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 30;

    public static function getModelLabel(): string
    {
        return __('billing_panel.payments.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('billing_panel.payments.plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Payment::query()->where('needs_review', true)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['customer', 'order']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PaymentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
            'view' => ViewPayment::route('/{record}'),
        ];
    }
}
