<?php

namespace App\Filament\Resources\Cms\Forms\Pages;

use App\Auth\Permission;
use App\Filament\Resources\Cms\Forms\FormSubmissionExporter;
use App\Filament\Resources\Cms\Forms\FormSubmissionResource;
use Filament\Actions\ExportAction;
use Filament\Resources\Pages\ListRecords;

class ListFormSubmissions extends ListRecords
{
    protected static string $resource = FormSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()
                ->label(__('transfers.export_action'))
                ->exporter(FormSubmissionExporter::class)
                ->authorize(Permission::CmsFormsExport),
        ];
    }
}
