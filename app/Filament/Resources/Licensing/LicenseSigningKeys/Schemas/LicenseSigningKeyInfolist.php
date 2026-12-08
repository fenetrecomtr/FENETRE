<?php

namespace App\Filament\Resources\Licensing\LicenseSigningKeys\Schemas;

use App\Enums\Licensing\SigningKeyStatus;
use App\Models\LicenseSigningKey;
use App\Services\Licensing\SigningKeyManager;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

/** İmza anahtarı ayrıntısı: genel anahtar ve rotasyon ilerlemesi. Özel anahtar hiçbir koşulda gösterilmez. */
class LicenseSigningKeyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('license_panel.sections.general'))->columns(3)->schema([
                TextEntry::make('kid')->label(__('license_panel.fields.kid'))->fontFamily(FontFamily::Mono),
                TextEntry::make('status')->label(__('license_panel.fields.status'))->badge(),
                TextEntry::make('algorithm')->label(__('license_panel.fields.algorithm'))->fontFamily(FontFamily::Mono),
                TextEntry::make('fingerprint')->label(__('license_panel.fields.fingerprint'))->fontFamily(FontFamily::Mono)->copyable()->columnSpanFull(),
                TextEntry::make('min_client_version')->label(__('license_panel.fields.min_client_version'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('activated_at')->label(__('license_panel.fields.activated_at'))->dateTime()->placeholder('—'),
                TextEntry::make('retired_at')->label(__('license_panel.fields.retired_at'))->dateTime()->placeholder('—'),
                TextEntry::make('licenses_count')->label(__('license_panel.fields.pinned_licenses')),
                TextEntry::make('remaining')
                    ->label(__('license_panel.fields.remaining_licenses'))
                    ->state(fn (LicenseSigningKey $record): ?int => $record->status === SigningKeyStatus::Next ? app(SigningKeyManager::class)->remainingLicenseCount($record) : null)
                    ->placeholder('—'),
            ]),
            Section::make(__('license_panel.fields.public_key'))->schema([
                TextEntry::make('public_key_pem')->hiddenLabel()->fontFamily(FontFamily::Mono)->copyable()->extraAttributes(['class' => 'whitespace-pre-wrap break-all']),
            ]),
        ]);
    }
}
