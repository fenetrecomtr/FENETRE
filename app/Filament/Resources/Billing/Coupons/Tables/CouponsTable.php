<?php

namespace App\Filament\Resources\Billing\Coupons\Tables;

use App\Enums\Billing\CouponType;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Models\Billing\Coupon;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('amounts')->withExists('redemptions')->withCount(['redemptions as active_redemptions_count' => fn (Builder $q) => $q->whereNull('released_at')]))
            ->columns([
                TextColumn::make('code')->label(__('billing_panel.fields.coupon_code'))->fontFamily(FontFamily::Mono)->searchable()->sortable()->copyable(),
                TextColumn::make('name')->label(__('billing_panel.fields.name'))->searchable(),
                TextColumn::make('discount')->label(__('billing_panel.coupons.fields.discount'))
                    ->state(fn (Coupon $record): string => $record->type === CouponType::Percent
                        ? rtrim(rtrim((string) $record->percent_off, '0'), '.').' %'
                        : $record->amounts->map(fn ($amount): string => MoneyDisplay::format($amount->amount_off, $amount->currency))->implode(' / ')),
                TextColumn::make('duration')->label(__('billing_panel.coupons.fields.duration'))->badge()->color('gray'),
                TextColumn::make('usage')->label(__('billing_panel.coupons.fields.usage'))
                    ->state(fn (Coupon $record): string => $record->active_redemptions_count.' / '.($record->max_redemptions ?? '∞')),
                TextColumn::make('valid_until')->label(__('billing_panel.coupons.fields.valid_until'))->dateTime()->sortable()->placeholder('—'),
                IconColumn::make('is_active')->label(__('billing_panel.fields.active'))->boolean(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('type')->label(__('billing_panel.fields.discount_type'))->options(CouponType::class),
                Filter::make('active')->label(__('billing_panel.filters.only_active'))->toggle()->query(fn (Builder $query): Builder => $query->where('is_active', true)),
                Filter::make('expired')->label(__('billing_panel.filters.expired'))->toggle()->query(fn (Builder $query): Builder => $query->where('valid_until', '<', now())),
            ])
            ->recordActions([EditAction::make()->iconButton(), DeleteAction::make()->iconButton()]);
    }
}
