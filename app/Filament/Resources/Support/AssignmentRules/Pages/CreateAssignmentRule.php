<?php

namespace App\Filament\Resources\Support\AssignmentRules\Pages;

use App\Filament\Resources\Support\AssignmentRules\AssignmentRuleResource;
use App\Models\Support\AssignmentRule;
use Filament\Resources\Pages\CreateRecord;

class CreateAssignmentRule extends CreateRecord
{
    use HandlesRuleDefinition;

    protected static string $resource = AssignmentRuleResource::class;

    /** Yeni kural listenin sonuna eklenir. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = $this->definitionFromForm($data);
        $data['position'] = ((int) AssignmentRule::query()->withTrashed()->max('position')) + 1;

        return $data;
    }
}
