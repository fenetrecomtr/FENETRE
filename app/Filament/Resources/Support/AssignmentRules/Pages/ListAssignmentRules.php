<?php

namespace App\Filament\Resources\Support\AssignmentRules\Pages;

use App\Filament\Resources\Support\AssignmentRules\Actions\DryRunRulesAction;
use App\Filament\Resources\Support\AssignmentRules\AssignmentRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAssignmentRules extends ListRecords
{
    protected static string $resource = AssignmentRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [DryRunRulesAction::make(), CreateAction::make()];
    }
}
