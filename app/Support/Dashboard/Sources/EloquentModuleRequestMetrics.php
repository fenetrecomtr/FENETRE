<?php

namespace App\Support\Dashboard\Sources;

use App\Contracts\Dashboard\ModuleRequestMetrics;
use App\Enums\Licensing\ModuleRequestStatus;
use App\Models\LicenseModuleRequest;
use App\Support\Dashboard\Cache\RemembersMetric;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\Rows\ModuleRequestRow;
use Carbon\CarbonImmutable;

/** Bekleyen (açık veya işlemde) modül talepleri; en çok tekrarlanan ve en yeni talep önde. */
final class EloquentModuleRequestMetrics implements ModuleRequestMetrics
{
    use RemembersMetric;

    /** @var list<string> */
    private const PENDING = [ModuleRequestStatus::Open->value, ModuleRequestStatus::InProgress->value];

    public function open(int $limit): MetricResult
    {
        return $this->remember(DashboardDomain::ModuleRequests, 'open:'.$limit, null, $this->ttl(), function () use ($limit): MetricResult {
            $rows = LicenseModuleRequest::query()
                ->whereIn('status', self::PENDING)
                ->select(['id', 'public_id', 'license_id', 'module_id', 'request_count', 'last_requested_at'])
                ->with([
                    'license' => fn ($query) => $query->withTrashed()->select(['id', 'customer_id', 'key_hint']),
                    'license.customer' => fn ($query) => $query->withTrashed()->select(['id', 'name']),
                    'module' => fn ($query) => $query->withTrashed()->select(['id', 'key']),
                ])
                ->orderByDesc('request_count')
                ->orderByDesc('last_requested_at')
                ->limit($limit)
                ->get()
                ->map(fn (LicenseModuleRequest $request): ModuleRequestRow => new ModuleRequestRow(
                    $request->public_id,
                    (string) $request->license->key_hint,
                    $request->license->customer->name,
                    $request->module->key,
                    $request->request_count,
                    CarbonImmutable::instance($request->last_requested_at),
                ))
                ->all();

            return $rows === [] ? MetricResult::empty() : MetricResult::value($rows);
        });
    }

    public function openCount(): MetricResult
    {
        return $this->remember(DashboardDomain::ModuleRequests, 'open_count', null, $this->ttl(), fn (): MetricResult => MetricResult::value(
            LicenseModuleRequest::query()->whereIn('status', self::PENDING)->count(),
        ));
    }

    private function ttl(): int
    {
        return (int) config('panel.dashboard.cache_ttl.lists', 60);
    }
}
