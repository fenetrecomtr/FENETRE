<?php

namespace App\Services\Monitoring\Status\Http;

use App\Settings\MonitoringSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Halka açık durum sayfası kapalıyken (varsayılan) tüm uçlar 404 verir; sayfanın varlığı da sezdirilmez. */
final class EnsureStatusEnabled
{
    public function __construct(private readonly MonitoringSettings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->settings->enabled && $this->settings->public_status_enabled, 404);

        return $next($request);
    }
}
