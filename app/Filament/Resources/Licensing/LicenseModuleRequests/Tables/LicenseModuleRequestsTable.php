<?php

namespace App\Filament\Resources\Licensing\LicenseModuleRequests\Tables;

use App\Enums\Licensing\ModuleRequestStatus;
use App\Filament\Actions\Licensing\DateRangeFilter;
use App\Filament\Actions\Licensing\ModuleRequestActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Modül talebi listesi; varsayılan görünüm yalnızca işlem bekleyen (açık/işlemde) talepleri gösterir. */
class LicenseModuleRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('license.key_hint')->label(__('license_panel.fields.key_hint'))->fontFamily(FontFamily::Mono)->searchable(),
                TextColumn::make('license.customer.name')->label(__('license_panel.fields.customer')),
                TextColumn::make('module.name')->label(__('license_panel.fields.module')),
                TextColumn::make('module.key')->label(__('license_panel.fields.module_key'))->fontFamily(FontFamily::Mono)->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->label(__('license_panel.fields.status'))->badge()->sortable(),
                TextColumn::make('request_count')->label(__('license_panel.fields.request_count'))->sortable(),
                TextColumn::make('last_requested_at')->label(__('license_panel.fields.last_requested_at'))->since()->dateTimeTooltip()->sortable(),
                TextColumn::make('handler.name')->label(__('license_panel.fields.handled_by'))->placeholder('—')->toggleable(),
            ])
            ->defaultSort('last_requested_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('license_panel.fields.status'))
                    ->options(ModuleRequestStatus::class)
                    ->multiple()
                    ->default([ModuleRequestStatus::Open->value, ModuleRequestStatus::InProgress->value]),
                SelectFilter::make('module_id')->label(__('license_panel.fields.module'))->relationship('module', 'key')->searchable()->preload()->multiple(),
                DateRangeFilter::make('last_requested_at', __('license_panel.fields.last_requested_at')),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(['default' => 1, 'md' => 3])
            ->persistFiltersInSession()
            ->recordActions([
                ViewAction::make()->iconButton(),
                ActionGroup::make(ModuleRequestActions::all()),
            ])
            ->recordAction(ViewAction::class)
            ->toolbarActions([
                BulkActionGroup::make([
                    ModuleRequestActions::bulkStartProgress(),
                    ModuleRequestActions::bulkDecline(),
                ]),
            ]);
    }
}
