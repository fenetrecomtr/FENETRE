<?php

namespace App\Filament\Pages\Billing;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Contracts\Billing\SellerIdentityProvider;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Sistem: Faturalama Ayarları (salt okunur durum sayfası). Satıcı kimliği, belge numaralandırma, yenileme/hatırlatma
 * ve ödeme sağlayıcı durumu ortam yapılandırmasından (`config/billing.php`, `.env`) okunur ve burada özetlenir.
 * Anahtarlar ve sırlar ASLA gösterilmez; sağlayıcı için yalnız "yapılandırıldı / yapılandırılmadı" ve mod bilgisi vardır.
 */
class ManageBillingSettings extends Page
{
    use AuthorizesByPermission;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 73;

    protected static ?string $slug = 'billing-settings';

    protected static function requiredPermission(): Permission
    {
        return Permission::SettingsBillingView;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }

    public static function getNavigationLabel(): string
    {
        return __('billing_panel.settings.title');
    }

    public function getTitle(): string
    {
        return __('billing_panel.settings.title');
    }

    public function getSubheading(): string
    {
        return __('billing_panel.settings.subheading');
    }

    public function content(Schema $schema): Schema
    {
        $seller = app(SellerIdentityProvider::class)->identity();
        $none = __('billing_panel.common.not_set');

        return $schema->components([
            Section::make(__('billing_panel.settings.sections.seller'))->icon(Heroicon::OutlinedBuildingOffice)->columns(3)->schema([
                TextEntry::make('seller_name')->label(__('billing_panel.settings.seller_name'))->state($seller->name),
                TextEntry::make('seller_tax_office')->label(__('billing_panel.fields.tax_office'))->state($seller->taxOffice ?? $none),
                TextEntry::make('seller_tax_id')->label(__('billing_panel.fields.tax_id'))->state($seller->taxId ?? $none)->fontFamily(FontFamily::Mono),
                TextEntry::make('seller_email')->label(__('billing_panel.fields.email'))->state($seller->email ?? $none),
                TextEntry::make('seller_phone')->label(__('billing_panel.settings.phone'))->state($seller->phone ?? $none),
                TextEntry::make('seller_country')->label(__('billing_panel.fields.country'))->state(app(SellerIdentityProvider::class)->countryCode()),
                TextEntry::make('seller_address')->label(__('billing_panel.fields.address'))->state($seller->address ?? $none)->columnSpanFull(),
            ]),
            Section::make(__('billing_panel.settings.sections.numbering'))->icon(Heroicon::OutlinedHashtag)->columns(3)->schema([
                TextEntry::make('invoice_prefix')->label(__('billing_panel.settings.invoice_prefix'))->state((string) config('billing.numbering.prefixes.invoice'))->fontFamily(FontFamily::Mono),
                TextEntry::make('credit_note_prefix')->label(__('billing_panel.settings.credit_note_prefix'))->state((string) config('billing.numbering.prefixes.credit_note'))->fontFamily(FontFamily::Mono),
                TextEntry::make('order_prefix')->label(__('billing_panel.settings.order_prefix'))->state((string) config('billing.numbering.prefixes.order'))->fontFamily(FontFamily::Mono),
            ]),
            Section::make(__('billing_panel.settings.sections.renewal'))->icon(Heroicon::OutlinedArrowPath)->columns(3)->schema([
                TextEntry::make('renewal_monthly')->label(__('billing_panel.settings.renewal_monthly'))->state(__('billing_panel.settings.days', ['count' => (int) config('billing.renewal_lead_days.monthly')])),
                TextEntry::make('renewal_yearly')->label(__('billing_panel.settings.renewal_yearly'))->state(__('billing_panel.settings.days', ['count' => (int) config('billing.renewal_lead_days.yearly')])),
                TextEntry::make('grace')->label(__('billing_panel.settings.grace'))->state(__('billing_panel.settings.days', ['count' => (int) config('billing.entitlement_grace_days')])),
                TextEntry::make('retry_days')->label(__('billing_panel.settings.retry_days'))->state(implode(', ', (array) config('billing.dunning.retry_days'))),
                TextEntry::make('suspend_after')->label(__('billing_panel.settings.suspend_after'))->state(__('billing_panel.settings.days', ['count' => (int) config('billing.dunning.suspend_after_days')])),
                TextEntry::make('cancel_after')->label(__('billing_panel.settings.cancel_after'))->state(__('billing_panel.settings.days', ['count' => (int) config('billing.dunning.cancel_after_days')])),
                TextEntry::make('refund_window')->label(__('billing_panel.settings.refund_window'))->state(__('billing_panel.settings.days', ['count' => (int) config('billing.refund_window_days')])),
                TextEntry::make('order_ttl')->label(__('billing_panel.settings.order_ttl'))->state(__('billing_panel.settings.minutes', ['count' => (int) config('billing.order_ttl_minutes')])),
                TextEntry::make('reporting_currency')->label(__('billing_panel.settings.reporting_currency'))->state((string) config('billing.reporting_currency')),
            ]),
            Section::make(__('billing_panel.settings.sections.providers'))->icon(Heroicon::OutlinedCreditCard)->description(__('billing_panel.settings.providers_hint'))->columns(3)->schema([
                TextEntry::make('mode')->label(__('billing_panel.settings.mode'))->badge()
                    ->state(config('billing.live_mode') ? __('billing_panel.settings.live') : __('billing_panel.settings.sandbox'))
                    ->color(config('billing.live_mode') ? 'danger' : 'warning'),
                TextEntry::make('iyzico')->label('iyzico')->badge()
                    ->state(self::providerState(filled(config('billing.gateways.iyzico.api_key')) && filled(config('billing.gateways.iyzico.secret_key'))))
                    ->color(fn (string $state): string => $state === __('billing_panel.settings.configured') ? 'success' : 'gray'),
                TextEntry::make('stripe')->label('Stripe')->badge()
                    ->state(self::providerState(filled(config('billing.gateways.stripe.secret_key'))))
                    ->color(fn (string $state): string => $state === __('billing_panel.settings.configured') ? 'success' : 'gray'),
            ]),
        ]);
    }

    private static function providerState(bool $configured): string
    {
        return $configured ? __('billing_panel.settings.configured') : __('billing_panel.settings.not_configured');
    }
}
