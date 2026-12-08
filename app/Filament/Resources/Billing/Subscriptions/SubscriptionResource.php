<?php

namespace App\Filament\Resources\Billing\Subscriptions;

use App\Enums\Billing\SubscriptionStatus;
use App\Filament\Resources\Billing\Concerns\InBillingNavigationGroup;
use App\Filament\Resources\Billing\Concerns\IsReadOnlyResource;
use App\Filament\Resources\Billing\Subscriptions\Pages\ListSubscriptions;
use App\Filament\Resources\Billing\Subscriptions\Pages\ViewSubscription;
use App\Filament\Resources\Billing\Subscriptions\Schemas\SubscriptionInfolist;
use App\Filament\Resources\Billing\Subscriptions\Tables\SubscriptionsTable;
use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Models\Billing\Subscription;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Faturalama: Abonelikler. Dönem, kalem ve durum yalnız servislerle değişir; panelde iptal, devam ettirme, dönem
 * uzatma, modül ekleme/kaldırma ve plan değişimi eylemleri sunulur.
 */
class SubscriptionResource extends Resource
{
    use InBillingNavigationGroup, IsReadOnlyResource, UsesReadableRouteKey;

    protected static ?string $model = Subscription::class;

    protected static ?string $recordTitleAttribute = 'public_id';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static ?int $navigationSort = 40;

    public static function getModelLabel(): string
    {
        return __('billing_panel.subscriptions.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('billing_panel.subscriptions.plural');
    }

    /** Ödemesi gecikmiş abonelik sayısı. */
    public static function getNavigationBadge(): ?string
    {
        $count = Subscription::query()->where('status', SubscriptionStatus::PastDue->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['customer', 'items.plan', 'items.module']);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SubscriptionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubscriptionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscriptions::route('/'),
            'view' => ViewSubscription::route('/{record}'),
        ];
    }
}
