<?php

namespace App\Filament\Resources\Comms\Messages\Pages;

use App\Auth\Permission;
use App\Filament\Resources\Comms\Concerns\HasSavedFilters;
use App\Filament\Resources\Comms\Messages\OutboundMessageExporter;
use App\Filament\Resources\Comms\Messages\OutboundMessageResource;
use Filament\Actions\ExportAction;
use Filament\Resources\Pages\ListRecords;

class ListOutboundMessages extends ListRecords
{
    use HasSavedFilters;

    protected static string $resource = OutboundMessageResource::class;

    /** Kayıtlı filtrelerin ait olduğu liste anahtarı. */
    public const FILTER_SCOPE = 'comms_messages';

    protected function savedFilterScope(): string
    {
        return self::FILTER_SCOPE;
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->savedFiltersActions(),
            ExportAction::make()
                ->label(__('transfers.export_action'))
                ->exporter(OutboundMessageExporter::class)
                ->authorize(Permission::MessageLogExport),
        ];
    }
}
