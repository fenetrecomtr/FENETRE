<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Enums\CustomerType;
use App\Filament\Resources\Monitoring\Support\CustomerHealth;
use App\Support\Countries;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

/** Müşteri detay ekranı (salt okunur). */
class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $isOrganization = fn ($record): bool => $record?->type === CustomerType::Organization;

        return $schema->components([
            Section::make(__('customers.steps.identity'))->columns(3)->schema([
                TextEntry::make('type')->label(__('customers.fields.type'))->badge(),
                TextEntry::make('name')->label(__('customers.fields.name')),
                TextEntry::make('status')->label(__('customers.fields.status'))->badge(),
                TextEntry::make('legal_name')->label(__('customers.fields.legal_name'))->visible($isOrganization)->placeholder('—'),
                TextEntry::make('tax_office')->label(__('customers.fields.tax_office'))->visible($isOrganization)->placeholder('—'),
                TextEntry::make('tax_number')->label(__('customers.fields.tax_number'))->visible($isOrganization)->fontFamily(FontFamily::Mono)->placeholder('—'),
            ]),
            CustomerHealth::infolistEntry()->columnSpanFull(),
            Section::make(__('customers.steps.contact'))->columns(3)->schema([
                TextEntry::make('email')->label(__('customers.fields.email'))->placeholder('—')->copyable(),
                TextEntry::make('phone')->label(__('customers.fields.phone'))->placeholder('—'),
                TextEntry::make('website')->label(__('customers.fields.website'))->placeholder('—'),
                TextEntry::make('locale')->label(__('customers.fields.locale'))
                    ->formatStateUsing(fn (string $state): string => config('locales.supported')[$state] ?? $state),
            ]),
            Section::make(__('customers.steps.address'))->columns(3)->schema([
                TextEntry::make('country_code')->label(__('customers.fields.country'))->placeholder('—')
                    ->formatStateUsing(fn (?string $state): ?string => $state ? (Countries::options(app()->getLocale())[$state] ?? $state) : null),
                TextEntry::make('city')->label(__('customers.fields.city'))->placeholder('—'),
                TextEntry::make('public_id')->label(__('customers.fields.public_id'))->fontFamily(FontFamily::Mono)->copyable(),
                TextEntry::make('address')->label(__('customers.fields.address'))->placeholder('—')->columnSpanFull(),
                TextEntry::make('notes')->label(__('customers.fields.notes'))->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }
}
