<?php

namespace App\Filament\Resources\Plans\Tables;

use App\Support\Search\TranslatedColumnSearch;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PlansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('catalog.fields.name'))
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatedColumnSearch::apply($query, 'name', $search)),
                TextColumn::make('code')->label(__('catalog.fields.code'))->fontFamily(FontFamily::Mono)->searchable()->sortable(),
                IconColumn::make('is_active')->label(__('catalog.fields.is_active'))->boolean(),
                IconColumn::make('is_purchasable')->label(__('billing_panel.catalog.is_purchasable'))->boolean(),
                TextColumn::make('trial_days')->label(__('billing_panel.catalog.trial_days'))->numeric()->sortable()->toggleable(),
                IconColumn::make('is_featured')->label(__('catalog.fields.is_featured'))->boolean(),
                TextColumn::make('prices_count')->label(__('catalog.fields.prices_count'))->counts('prices'),
                TextColumn::make('sort_order')->label(__('catalog.fields.sort_order'))->sortable(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                TrashedFilter::make(),
                Filter::make('purchasable')->label(__('billing_panel.catalog.only_purchasable'))->toggle()->query(fn ($query) => $query->where('is_purchasable', true)),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make(), RestoreBulkAction::make()]),
            ]);
    }
}
