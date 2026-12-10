<?php

namespace App\Support\Dashboard\Sources;

use App\Contracts\Dashboard\ServiceMetrics;
use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Page;
use App\Support\Dashboard\Cache\RemembersMetric;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\MetricResult;
use Illuminate\Database\Eloquent\Builder;

/** Hizmet sayfası ölçümleri: toplam, yayımdaki ve taslak sayıları. */
final class EloquentServiceMetrics implements ServiceMetrics
{
    use RemembersMetric;

    public function total(): MetricResult
    {
        return $this->count('total', fn (): int => $this->services()->count());
    }

    public function published(): MetricResult
    {
        return $this->count('published', fn (): int => $this->publishedServices()->count());
    }

    public function drafts(): MetricResult
    {
        return $this->count('drafts', fn (): int => $this->services()->count() - $this->publishedServices()->count());
    }

    /**
     * @param  callable(): int  $compute
     * @return MetricResult<int>
     */
    private function count(string $metric, callable $compute): MetricResult
    {
        return $this->remember(DashboardDomain::Content, $metric, null, (int) config('panel.dashboard.cache_ttl.counts', 60), fn (): MetricResult => MetricResult::value($compute()));
    }

    /** @return Builder<Page> */
    private function services(): Builder
    {
        return Page::query()->where('kind', PageKind::Service->value);
    }

    /** @return Builder<Page> En az bir dilde yayımda olan hizmetler. */
    private function publishedServices(): Builder
    {
        return $this->services()->whereHas('translations', fn (Builder $rows) => $rows->where('status', PublishStatus::Published->value));
    }
}
