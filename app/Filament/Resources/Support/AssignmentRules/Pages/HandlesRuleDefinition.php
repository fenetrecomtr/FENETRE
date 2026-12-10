<?php

namespace App\Filament\Resources\Support\AssignmentRules\Pages;

use App\Filament\Resources\Support\AssignmentRules\RuleFormMapper;
use App\Services\Support\Exceptions\InvalidRuleDefinition;
use App\Services\Support\Rules\RuleDefinitionValidator;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;

/**
 * Kural oluşturma/düzenleme sayfalarının ortak davranışı: form satırlarını `conditions`/`actions` JSON'una çevirir
 * ve kaydetmeden önce beyaz liste doğrulamasını çalıştırır. Geçersiz tanımda kaydetme durdurulur ve nedenler gösterilir.
 */
trait HandlesRuleDefinition
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function definitionFromForm(array $data): array
    {
        $data['conditions'] = RuleFormMapper::toConditions($data['condition_rows'] ?? []);
        $data['actions'] = RuleFormMapper::toActions($data['action_rows'] ?? []);
        unset($data['condition_rows'], $data['action_rows']);

        try {
            app(RuleDefinitionValidator::class)->validate($data['conditions'], $data['actions']);
        } catch (InvalidRuleDefinition $exception) {
            Notification::make()->danger()->title(__('support_panel.rules.invalid'))->body(new HtmlString(implode('<br>', array_map(e(...), $exception->problems))))->persistent()->send();
            $this->halt();
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function definitionToForm(array $data): array
    {
        $data['condition_rows'] = RuleFormMapper::fromConditions($data['conditions'] ?? []);
        $data['action_rows'] = RuleFormMapper::fromActions($data['actions'] ?? []);

        return $data;
    }
}
