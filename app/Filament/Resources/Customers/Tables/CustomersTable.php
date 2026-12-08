<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Filament\Resources\Customers\Filters\CustomerFilters;
use App\Filament\Resources\Monitoring\Support\CustomerHealth;
use App\Models\Monitoring\InstallationMonitor;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/** Müşteri listesi. */
class CustomersTable
{
    public static function configure(Table $table): Table
    {
        $canSeeHealth = fn (): bool => Gate::allows('viewAny', InstallationMonitor::class);

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $canSeeHealth() ? CustomerHealth::scope($query) : $query)
            ->columns([
                TextColumn::make('name')->label(__('customers.fields.name'))->searchable()->sortable(),
                TextColumn::make('type')->label(__('customers.fields.type'))->badge()->sortable(),
                TextColumn::make('email')->label(__('customers.fields.email'))->searchable()->copyable(),
                TextColumn::make('phone')->label(__('customers.fields.phone'))->searchable(),
                TextColumn::make('status')->label(__('customers.fields.status'))->badge()->sortable(),
                TextColumn::make('country_code')->label(__('customers.fields.country'))->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('city')->label(__('customers.fields.city'))->searchable()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('locale')->label(__('customers.fields.locale'))->badge()->toggleable(isToggledHiddenByDefault: true),
                CustomerHealth::column()->visible($canSeeHealth),
                TextColumn::make('installations_count')->label(__('customers.fields.installations'))->counts('installations')->sortable(),
                TextColumn::make('created_at')->label(__('customers.fields.created_at'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->label(__('filters.updated_at'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters(CustomerFilters::make(), layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['default' => 1, 'md' => 2, 'xl' => 4])
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->recordActions([
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
