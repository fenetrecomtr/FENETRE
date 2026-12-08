<?php

namespace App\Filament\Widgets\Dashboard;

use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Filament\Widgets\Dashboard\Concerns\ReadsDashboardFilter;
use App\Filament\Widgets\Dashboard\Support\WidgetState;
use App\Livewire\Dashboard\Concerns\HasDashboardPlacement;
use App\Livewire\Dashboard\Concerns\RefreshesOnDomainChange;
use App\Support\Dashboard\MetricResult;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/**
 * Kontrol paneli liste bileşenlerinin ortak tabanı. Alt sınıf yalnız "hangi ölçüm, hangi sütunlar, satır nasıl
 * yazılır" sorularını yanıtlar; durum gösterimi (hata, boş, bayat) ve erişilebilir tablo işaretlemesi burada tek yerde.
 *
 * Satır verisi yalnız sunum metnidir (Blade `{{ }}` ile kaçışlanır); satır bağlantıları `public_id` ile kurulur.
 */
abstract class MetricTableWidget extends Widget
{
    use AuthorizesWidgetByPermission;
    use HasDashboardPlacement;
    use ReadsDashboardFilter;
    use RefreshesOnDomainChange;

    protected string $view = 'filament.dashboard.metric-table';

    protected int|string|array $columnSpan = ['default' => 1, 'md' => 6, 'xl' => 6];

    /** Bileşen başlığı. */
    abstract protected function heading(): string;

    /** Başlık ikonu. */
    abstract protected function icon(): Heroicon;

    /** @return MetricResult<list<object>> */
    abstract protected function result(): MetricResult;

    /**
     * Sütun anahtarı => başlık.
     *
     * @return array<string, string>
     */
    abstract protected function columns(): array;

    /**
     * Bir satırı sunuma çevirir.
     *
     * @return array{cells: array<string, string>, url: ?string, badge?: array{label: string, color: string}}
     */
    abstract protected function present(object $row): array;

    /** Boş durum başlığı (kaynak var, kayıt yok). */
    abstract protected function emptyHeading(): string;

    /** "Tümünü gör" bağlantısı; yoksa null. */
    protected function viewAllUrl(): ?string
    {
        return null;
    }

    /**
     * Bir kaydın görüntüleme sayfası bağlantısı. Kimlik YALNIZ `public_id`'dir; kaynağı görmeye yetkisi olmayan
     * kullanıcı için ya da sayfa yoksa null (satır düz metin kalır).
     *
     * @param  class-string<resource>  $resource
     */
    protected function recordUrl(string $resource, string $publicId, string $page = 'view'): ?string
    {
        return $resource::canViewAny() && array_key_exists($page, $resource::getPages())
            ? $resource::getUrl($page, ['record' => $publicId])
            : null;
    }

    /** Kaynağın liste sayfası bağlantısı; yetki yoksa null. */
    protected function indexUrl(string $resource): ?string
    {
        return $resource::canViewAny() ? $resource::getUrl('index') : null;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $result = $this->result();
        $state = WidgetState::of($result);

        return [
            'heading' => $this->heading(),
            'icon' => $this->icon(),
            'state' => $state,
            'columns' => $this->columns(),
            'rows' => $state->hasValue() ? array_map(fn (object $row): array => $this->present($row), (array) $result->value) : [],
            'asOf' => $result->asOf,
            'emptyHeading' => $this->emptyHeading(),
            'viewAllUrl' => $state->hasValue() ? $this->viewAllUrl() : null,
        ];
    }
}
