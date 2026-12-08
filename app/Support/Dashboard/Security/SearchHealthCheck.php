<?php

namespace App\Support\Dashboard\Security;

use App\Services\Search\SearchEngineHealth;
use App\Support\Dashboard\Rows\SecurityAlert;

/** Harici arama motoru (Meilisearch) yapılandırılmışken ulaşılamıyorsa uyarır; arama veritabanı motoruna düşer. */
final class SearchHealthCheck implements SecurityCheck
{
    public function __construct(private readonly SearchEngineHealth $health) {}

    public function evaluate(): ?SecurityAlert
    {
        if (! $this->health->usesExternalEngine() || $this->health->isReachable()) {
            return null;
        }

        return new SecurityAlert(SecurityAlertKey::Search->value, AlertSeverity::Warning->value, 'unreachable');
    }
}
