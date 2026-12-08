<?php

namespace App\Listeners\Integration;

use App\Models\Ops\HealthCheckResult;
use App\Services\Integration\HealthSignalRouter;
use Throwable;

/** Her yeni sağlık denetimi sonucunu alana özgü sistem olaylarına yönlendirir; yönlendirme hatası denetimi bozmaz. */
final class RouteHealthResult
{
    public function __construct(private readonly HealthSignalRouter $router) {}

    public function whenCreated(HealthCheckResult $result): void
    {
        try {
            $this->router->route($result);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
