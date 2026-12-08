<?php

namespace App\Filament\Resources\Licensing\LicenseModuleRequests\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

/** Modül talebi ayrıntısı (salt okunur). */
class LicenseModuleRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('license_panel.sections.general'))->columns(3)->schema([
                TextEntry::make('license.customer.name')->label(__('license_panel.fields.customer')),
                TextEntry::make('license.key_hint')->label(__('license_panel.fields.key_hint'))->fontFamily(FontFamily::Mono),
                TextEntry::make('module.name')->label(__('license_panel.fields.module')),
                TextEntry::make('status')->label(__('license_panel.fields.status'))->badge(),
                TextEntry::make('request_count')->label(__('license_panel.fields.request_count')),
                TextEntry::make('last_ip')->label(__('license_panel.fields.last_ip'))->fontFamily(FontFamily::Mono)->placeholder('—'),
                TextEntry::make('first_requested_at')->label(__('license_panel.fields.first_requested_at'))->dateTime(),
                TextEntry::make('last_requested_at')->label(__('license_panel.fields.last_requested_at'))->dateTime(),
            ]),
            Section::make(__('license_panel.sections.handling'))->columns(3)->schema([
                TextEntry::make('handler.name')->label(__('license_panel.fields.handled_by'))->placeholder('—'),
                TextEntry::make('handled_at')->label(__('license_panel.fields.handled_at'))->dateTime()->placeholder('—'),
                TextEntry::make('handling_note')->label(__('license_panel.fields.handling_note'))->placeholder('—'),
            ]),
        ]);
    }
}
