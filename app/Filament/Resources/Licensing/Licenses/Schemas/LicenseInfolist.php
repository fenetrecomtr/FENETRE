<?php

namespace App\Filament\Resources\Licensing\Licenses\Schemas;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\License;
use App\Services\Licensing\Release\ReleaseChannel;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

/**
 * Lisans ayrıntı sayfası. Ham anahtar burada GÖSTERİLMEZ (yalnız ipucu); anahtar "Anahtarı Göster" eyleminden görülür.
 */
class LicenseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('license_panel.sections.general'))->columns(3)->schema([
                TextEntry::make('customer.name')
                    ->label(__('license_panel.fields.customer'))
                    ->url(fn (License $record): ?string => $record->customer !== null ? CustomerResource::getUrl('view', ['record' => $record->customer]) : null),
                TextEntry::make('plan.name')->label(__('license_panel.fields.plan')),
                TextEntry::make('status')->label(__('license_panel.fields.status'))->badge(),
                TextEntry::make('key_hint')
                    ->label(__('license_panel.fields.key_hint'))
                    ->formatStateUsing(fn (string $state): string => self::maskedHint($state))
                    ->fontFamily(FontFamily::Mono),
                TextEntry::make('issued_at')->label(__('license_panel.fields.issued_at'))->dateTime(),
                TextEntry::make('expires_at')->label(__('license_panel.fields.expires_at'))->dateTime()->placeholder(__('license_panel.never_expires')),
                TextEntry::make('grace_days')->label(__('license_panel.fields.grace_days'))->placeholder(__('license_panel.default_value')),
                TextEntry::make('max_activations')->label(__('license_panel.fields.max_activations')),
                TextEntry::make('update_channel')->label(__('license_panel.fields.update_channel'))->badge()->formatStateUsing(fn (string $state): string => ReleaseChannel::tryFrom($state)?->getLabel() ?? $state),
                TextEntry::make('status_reason')->label(__('license_panel.fields.status_reason'))->formatStateUsing(fn ($state, License $record): ?string => $record->statusReasonLabel())->placeholder('—'),
                TextEntry::make('public_id')->label(__('license_panel.fields.public_id'))->fontFamily(FontFamily::Mono)->copyable(),
                TextEntry::make('creator.name')->label(__('license_panel.fields.created_by'))->placeholder(__('license_panel.system')),
                TextEntry::make('updater.name')->label(__('license_panel.fields.updated_by'))->placeholder(__('license_panel.system')),
                TextEntry::make('notes')->label(__('license_panel.fields.notes'))->placeholder('—')->columnSpanFull(),
            ]),
            Section::make(__('license_panel.sections.entitlements'))->description(__('license_panel.help.entitlements'))->schema([
                TextEntry::make('entitlements')
                    ->hiddenLabel()
                    ->state(fn (License $record): array => $record->entitlementKeys())
                    ->badge()
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder(__('license_panel.no_entitlements')),
            ]),
            Section::make(__('license_panel.sections.health'))->columns(4)->schema([
                TextEntry::make('last_check_at')->label(__('license_panel.fields.last_check_at'))->since()->placeholder(__('license_panel.never_checked')),
                TextEntry::make('last_check_verdict')->label(__('license_panel.fields.last_check_verdict'))->badge()->placeholder('—'),
                TextEntry::make('reported_version')->label(__('license_panel.fields.reported_version'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('active_activations_count')->label(__('license_panel.fields.active_bindings'))->numeric(),
            ]),
        ]);
    }

    /** Anahtar ipucu listede ve ayrıntıda aynı maskeli biçimde gösterilir. */
    public static function maskedHint(string $hint): string
    {
        return '•••••-'.$hint;
    }
}
