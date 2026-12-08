<?php

namespace App\Filament\Resources\Licensing\LicenseCheckLogs\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

/** Kontrol günlüğü satırı (salt okunur). Sunulan anahtarın yalnız özeti (hash) bulunur; ham anahtar yoktur. */
class LicenseCheckLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('license_panel.sections.general'))->columns(3)->schema([
                TextEntry::make('created_at')->label(__('license_panel.fields.time'))->dateTime(),
                TextEntry::make('endpoint')->label(__('license_panel.fields.endpoint'))->badge(),
                TextEntry::make('outcome')->label(__('license_panel.fields.outcome'))->badge(),
                TextEntry::make('license.key_hint')->label(__('license_panel.fields.key_hint'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('domain')->label(__('license_panel.fields.domain'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('client_version')->label(__('license_panel.fields.client_version'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('http_status')->label(__('license_panel.fields.http_status')),
                TextEntry::make('duration_ms')->label(__('license_panel.fields.duration_ms'))->suffix(' ms'),
                TextEntry::make('ip')->label(__('license_panel.fields.ip'))->fontFamily(FontFamily::Mono),
                TextEntry::make('request_id')->label(__('license_panel.fields.request_id'))->fontFamily(FontFamily::Mono)->copyable(),
                TextEntry::make('key_hash')->label(__('license_panel.fields.key_hash'))->fontFamily(FontFamily::Mono)->placeholder('—')->columnSpan(2),
                TextEntry::make('user_agent')->label(__('license_panel.fields.user_agent'))->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }
}
