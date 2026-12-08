<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Concerns\UsesReadableRouteKey;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\BillingInvoicesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\BillingLedgerRelationManager;
use App\Filament\Resources\Customers\RelationManagers\BillingOrdersRelationManager;
use App\Filament\Resources\Customers\RelationManagers\BillingSubscriptionsRelationManager;
use App\Filament\Resources\Customers\RelationManagers\ContactsRelationManager;
use App\Filament\Resources\Customers\RelationManagers\InstallationsRelationManager;
use App\Filament\Resources\Customers\RelationManagers\LicensesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\MonitoringStatusRelationManager;
use App\Filament\Resources\Customers\RelationManagers\SupportRelationManager;
use App\Filament\Resources\Customers\Schemas\CustomerForm;
use App\Filament\Resources\Customers\Schemas\CustomerInfolist;
use App\Filament\Resources\Customers\Tables\CustomersTable;
use App\Filament\Support\RelationManagerDiscovery;
use App\Models\Customer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/** Müşteriler: kişi ve kuruluşlar, iletişim kişileri ve kurulumları. */
class CustomerResource extends Resource
{
    use UsesReadableRouteKey;

    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    protected static int $globalSearchResultsLimit = 8;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.sales');
    }

    public static function getModelLabel(): string
    {
        return __('customers.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('customers.plural');
    }

    /** @return array<int, string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'legal_name', 'email', 'phone', 'tax_number', 'city', 'contacts.name', 'contacts.email', 'contacts.phone'];
    }

    /** @return array<string, string|null> */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        if (! $record instanceof Customer) {
            return [];
        }

        return array_filter([
            __('customers.fields.type') => $record->type->getLabel(),
            __('customers.fields.email') => $record->email,
            __('customers.fields.phone') => $record->phone,
            __('customers.fields.city') => $record->city,
        ]);
    }

    /** @return array<int, Action> */
    public static function getGlobalSearchResultActions(Model $record): array
    {
        return static::canEdit($record) ? [
            Action::make('edit')
                ->label(__('shortcuts.search.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->url(static::getUrl('edit', ['record' => $record])),
        ] : [];
    }

    public static function form(Schema $schema): Schema
    {
        return CustomerForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CustomerInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CustomersTable::configure($table);
    }

    public static function getRelations(): array
    {
        // Müşteri 360 sekme sırası: kişiler, kurulumlar, lisanslar, faturalama, destek, izleme; etkinlikler sonda.
        // Bu listede olmayan yeni alan sekmeleri `RelationManagers/` klasöründen otomatik bulunup araya eklenir.
        return RelationManagerDiscovery::discover(
            __DIR__.'/RelationManagers',
            __NAMESPACE__.'\\RelationManagers',
            first: [
                ContactsRelationManager::class,
                InstallationsRelationManager::class,
                LicensesRelationManager::class,
                BillingSubscriptionsRelationManager::class,
                BillingOrdersRelationManager::class,
                BillingInvoicesRelationManager::class,
                BillingLedgerRelationManager::class,
                SupportRelationManager::class,
                MonitoringStatusRelationManager::class,
            ],
            last: [ActivitiesRelationManager::class],
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'create' => CreateCustomer::route('/create'),
            'view' => ViewCustomer::route('/{record}'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
