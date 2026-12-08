<?php

namespace App\Filament\Resources\Licensing\LicenseActivations\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

/** Aktivasyon ayrıntısı (salt okunur). */
class LicenseActivationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('license_panel.sections.general'))->columns(3)->schema([
                TextEntry::make('domain')->label(__('license_panel.fields.domain'))->fontFamily(FontFamily::Mono)->copyable(),
                TextEntry::make('status')->label(__('license_panel.fields.status'))->badge(),
                TextEntry::make('license.customer.name')->label(__('license_panel.fields.customer')),
                TextEntry::make('license.key_hint')->label(__('license_panel.fields.key_hint'))->fontFamily(FontFamily::Mono),
                TextEntry::make('installation.label')->label(__('license_panel.fields.installation'))->placeholder('—'),
                TextEntry::make('reported_version')->label(__('license_panel.fields.reported_version'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('first_activated_at')->label(__('license_panel.fields.first_activated_at'))->dateTime(),
                TextEntry::make('last_activated_at')->label(__('license_panel.fields.last_activated_at'))->dateTime(),
                TextEntry::make('last_seen_at')->label(__('license_panel.fields.last_seen_at'))->dateTime(),
                TextEntry::make('last_ip')->label(__('license_panel.fields.last_ip'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('activation_count')->label(__('license_panel.fields.activation_count')),
                TextEntry::make('public_id')->label(__('license_panel.fields.public_id'))->fontFamily(FontFamily::Mono)->copyable(),
            ]),
            Section::make(__('license_panel.sections.binding_reset'))->columns(3)->visible(fn ($record): bool => $record->released_at !== null)->schema([
                TextEntry::make('released_at')->label(__('license_panel.fields.released_at'))->dateTime(),
                TextEntry::make('releasedBy.name')->label(__('license_panel.fields.released_by'))->placeholder('—'),
                TextEntry::make('release_reason')->label(__('license_panel.fields.release_reason'))->placeholder('—'),
            ]),
        ]);
    }
}
