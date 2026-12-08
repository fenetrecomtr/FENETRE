<?php

namespace App\Filament\Resources\Support\AssignmentRules\Pages;

use App\Filament\Resources\Support\AssignmentRules\AssignmentRuleResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditAssignmentRule extends EditRecord
{
    use HandlesRuleDefinition;

    protected static string $resource = AssignmentRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), RestoreAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $this->definitionToForm($data);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->definitionFromForm($data);
    }
}
