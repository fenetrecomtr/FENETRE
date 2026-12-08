<?php

namespace App\Filament\Resources\Billing\Coupons\Schemas;

use App\Enums\Billing\CouponDuration;
use App\Enums\Billing\CouponScope;
use App\Enums\Billing\CouponType;
use App\Enums\Billing\ItemKind;
use App\Enums\Currency;
use App\Models\Module;
use App\Models\Plan;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/** Kupon formu: kod, indirim (yüzde veya para birimi başına sabit tutar), süre, kapsam, limitler ve geçerlilik. */
class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('billing_panel.coupons.sections.definition'))->columns(2)->schema([
                TextInput::make('code')
                    ->label(__('billing_panel.fields.coupon_code'))
                    ->required()
                    ->maxLength(40)
                    ->alphaDash()
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : strtoupper(trim($state)))
                    ->unique(ignoreRecord: true)
                    ->extraInputAttributes(['class' => 'font-mono uppercase'])
                    ->suffixAction(
                        Action::make('generateCode')
                            ->icon('heroicon-o-sparkles')
                            ->tooltip(__('billing_panel.coupons.actions.generate_code'))
                            ->action(fn ($set) => $set('code', strtoupper(Str::random(10)))),
                    ),
                TextInput::make('name')->label(__('billing_panel.fields.name'))->required()->maxLength(150),
                Select::make('type')->label(__('billing_panel.fields.discount_type'))->options(CouponType::class)->required()->live()->default(CouponType::Percent->value),
                TextInput::make('percent_off')
                    ->label(__('billing_panel.coupons.fields.percent_off'))
                    ->numeric()->minValue(0.01)->maxValue(100)->suffix('%')
                    ->required(fn (Get $get): bool => $get('type') === CouponType::Percent)
                    ->visible(fn (Get $get): bool => $get('type') === CouponType::Percent),
                Repeater::make('amounts')
                    ->label(__('billing_panel.coupons.fields.amounts'))
                    ->relationship('amounts')
                    ->visible(fn (Get $get): bool => $get('type') === CouponType::Fixed)
                    ->minItems(fn (Get $get): int => $get('type') === CouponType::Fixed ? 1 : 0)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('currency')->label(__('billing_panel.fields.currency'))->options(Currency::class)->required()->distinct(),
                        TextInput::make('amount_off')->label(__('billing_panel.coupons.fields.amount_off'))->required()->numeric()->minValue(0.0001)->rule('decimal:0,4'),
                    ]),
                Toggle::make('is_active')->label(__('billing_panel.fields.active'))->default(true),
            ]),
            Section::make(__('billing_panel.coupons.sections.duration'))->columns(2)->schema([
                Select::make('duration')->label(__('billing_panel.coupons.fields.duration'))->options(CouponDuration::class)->required()->live()->default(CouponDuration::Once->value),
                TextInput::make('duration_cycles')
                    ->label(__('billing_panel.coupons.fields.duration_cycles'))
                    ->integer()->minValue(1)->maxValue(120)
                    ->required(fn (Get $get): bool => $get('duration') === CouponDuration::Repeating)
                    ->visible(fn (Get $get): bool => $get('duration') === CouponDuration::Repeating),
                DateTimePicker::make('valid_from')->label(__('billing_panel.coupons.fields.valid_from'))->seconds(false),
                DateTimePicker::make('valid_until')->label(__('billing_panel.coupons.fields.valid_until'))->seconds(false)->after('valid_from'),
            ]),
            Section::make(__('billing_panel.coupons.sections.scope'))->columns(2)->schema([
                Select::make('applies_to')->label(__('billing_panel.coupons.fields.applies_to'))->options(CouponScope::class)->required()->live()->default(CouponScope::Order->value),
                Repeater::make('targets')
                    ->label(__('billing_panel.coupons.fields.targets'))
                    ->relationship('targets')
                    ->visible(fn (Get $get): bool => $get('applies_to') === CouponScope::Specific)
                    ->minItems(fn (Get $get): int => $get('applies_to') === CouponScope::Specific ? 1 : 0)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('target_type')->label(__('billing_panel.fields.type'))->options(ItemKind::class)->required()->live(),
                        Select::make('target_id')->label(__('billing_panel.fields.name'))->required()->searchable()
                            ->options(fn (Get $get): array => match ($get('target_type')) {
                                ItemKind::Plan => Plan::query()->orderBy('sort_order')->get()->mapWithKeys(fn ($item): array => [$item->id => $item->name])->all(),
                                ItemKind::Module => Module::query()->orderBy('sort_order')->get()->mapWithKeys(fn ($item): array => [$item->id => $item->name])->all(),
                                default => [],
                            }),
                    ]),
            ]),
            Section::make(__('billing_panel.coupons.sections.limits'))->columns(3)->schema([
                TextInput::make('max_redemptions')->label(__('billing_panel.coupons.fields.max_redemptions'))->integer()->minValue(1)->helperText(__('billing_panel.coupons.fields.unlimited_hint')),
                TextInput::make('max_per_customer')->label(__('billing_panel.coupons.fields.max_per_customer'))->integer()->minValue(1)->default(1)->required(),
                Toggle::make('first_order_only')->label(__('billing_panel.coupons.fields.first_order_only'))->inline(false),
                Textarea::make('notes')->label(__('billing_panel.fields.notes'))->rows(2)->columnSpanFull(),
            ]),
        ]);
    }
}
