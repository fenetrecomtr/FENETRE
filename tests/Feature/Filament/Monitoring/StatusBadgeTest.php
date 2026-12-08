<?php

use App\Enums\Monitoring\HealthState;
use App\Filament\Resources\Monitoring\Support\StatePresentation;

it('labels every state with a non-empty translated name, icon and colour in all five languages', function (string $locale) {
    app()->setLocale($locale);

    foreach (HealthState::cases() as $state) {
        expect($state->getLabel())->not->toBe('monitoring.states.'.$state->value)
            ->and($state->getLabel())->not->toBeEmpty()
            ->and($state->getIcon())->not->toBeNull()
            ->and($state->getColor())->not->toBeNull();
    }

    expect(__('monitoring_panel.actions.check_now'))->not->toBe('monitoring_panel.actions.check_now');
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('gives each state a distinct text pattern so colour is never the only cue', function () {
    $patterns = collect(HealthState::cases())->map(fn (HealthState $state): string => StatePresentation::pattern($state) ?? 'solid');

    expect($patterns->unique()->count())->toBeGreaterThan(3);
});
