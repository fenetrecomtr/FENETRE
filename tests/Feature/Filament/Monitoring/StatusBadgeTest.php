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

it('gives each problem state its own text pattern and keeps healthy states solid', function () {
    $problemStates = [HealthState::Down, HealthState::Degraded, HealthState::Flapping, HealthState::Stale];

    $patterns = collect($problemStates)->map(fn (HealthState $state): ?string => StatePresentation::pattern($state));

    // Sorunlu her durum ayrı bir desen taşır (renk tek başına ipucu olmaz); diğer durumlar ikon ve metinle ayrışır.
    expect($patterns->filter()->unique()->count())->toBe(count($problemStates));

    foreach (array_filter(HealthState::cases(), fn (HealthState $state): bool => ! in_array($state, $problemStates, true)) as $state) {
        expect(StatePresentation::pattern($state))->toBeNull();
    }
});
