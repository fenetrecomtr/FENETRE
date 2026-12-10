<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Enums\CustomerStatus;
use App\Enums\CustomerType;
use App\Support\Countries;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Müşteri formu. Alan grupları hem düzenleme sayfasında (bölümler) hem de
 * oluşturma sihirbazında (adımlar) aynen kullanılır.
 */
class CustomerForm
{
    /** Telefon biçimi: form ve CSV içe aktarma aynı kuralı kullanır. */
    public const PHONE_PATTERN = '/^\+?[0-9 ()\-.]{6,30}$/';

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('customers.steps.identity'))->columns(2)->schema(self::identityFields()),
            Section::make(__('customers.steps.contact'))->columns(2)->schema(self::contactFields()),
            Section::make(__('customers.steps.address'))->columns(2)->schema(self::addressFields()),
        ]);
    }

    /** @return array<int, mixed> */
    public static function identityFields(): array
    {
        $isOrganization = fn (Get $get): bool => self::isOrganization($get('type'));

        return [
            ToggleButtons::make('type')
                ->label(__('customers.fields.type'))
                ->options(CustomerType::class)
                ->colors(['individual' => 'primary', 'organization' => 'primary'])
                ->default(CustomerType::Individual->value)
                ->inline()
                ->required()
                ->live()
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('customers.fields.name'))
                ->required()
                ->maxLength(150),
            Select::make('status')
                ->label(__('customers.fields.status'))
                ->options(CustomerStatus::class)
                ->default(CustomerStatus::Active->value)
                ->required()
                ->native(false),
            TextInput::make('legal_name')
                ->label(__('customers.fields.legal_name'))
                ->maxLength(200)
                ->visible($isOrganization),
            TextInput::make('tax_office')
                ->label(__('customers.fields.tax_office'))
                ->maxLength(100)
                ->visible($isOrganization),
            TextInput::make('tax_number')
                ->label(__('customers.fields.tax_number'))
                ->maxLength(30)
                ->visible($isOrganization),
        ];
    }

    /** @return array<int, mixed> */
    public static function contactFields(): array
    {
        return [
            TextInput::make('email')
                ->label(__('customers.fields.email'))
                ->email()
                ->maxLength(255),
            TextInput::make('phone')
                ->label(__('customers.fields.phone'))
                ->tel()
                ->regex(self::PHONE_PATTERN)
                ->maxLength(30),
            TextInput::make('website')
                ->label(__('customers.fields.website'))
                ->url()
                ->maxLength(255),
            Select::make('locale')
                ->label(__('customers.fields.locale'))
                ->options(config('locales.supported'))
                ->default(config('locales.default'))
                ->required()
                ->in(array_keys(config('locales.supported'))),
        ];
    }

    /** @return array<int, mixed> */
    public static function addressFields(): array
    {
        return [
            Select::make('country_code')
                ->label(__('customers.fields.country'))
                ->options(fn (): array => Countries::options(app()->getLocale()))
                ->searchable(),
            TextInput::make('city')
                ->label(__('customers.fields.city'))
                ->maxLength(100),
            Textarea::make('address')
                ->label(__('customers.fields.address'))
                ->rows(3)
                ->maxLength(5000)
                ->columnSpanFull(),
            Textarea::make('notes')
                ->label(__('customers.fields.notes'))
                ->rows(3)
                ->maxLength(5000)
                ->columnSpanFull(),
        ];
    }

    /** Tür durumu metin ya da enum olarak gelebilir; ikisi de aynı kuralla çözülür. */
    public static function isOrganization(CustomerType|string|null $type): bool
    {
        $type = $type instanceof CustomerType ? $type : CustomerType::tryFrom((string) $type);

        return $type === CustomerType::Organization;
    }
}
