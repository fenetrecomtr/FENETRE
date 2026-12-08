<?php

namespace App\Filament\Resources\Cms\Concerns;

use App\Models\Cms\Page;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Yönetim adreslerinde ULID yerine sayfanın kendi adresi (slug) kullanılır (eski ULID adresleri de çalışır): `/admin/cms/pages/referanslarimiz/edit`.
 * Alt sayfalarda üst sayfalar `--` ile eklenir: `/admin/cms/services/hizmetlerimiz--web-hizmetleri/edit`.
 * Anahtar, `Page::admin_route_key` niteliğinden gelir; burada aynı anahtardan kayda geri dönülür.
 */
trait UsesSlugRouteKey
{
    protected static ?string $recordRouteKeyName = 'admin_route_key';

    /**
     * Listede her satır için ek sorgu çıkmasın diye slug zincirini önceden yükler.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    protected static function withSlugRelations(Builder $query): Builder
    {
        return $query->with(['translations', 'parent.translations', 'parent.parent.translations']);
    }

    public static function resolveRecordRouteBinding(int|string $key, ?Closure $modifyQuery = null): ?Model
    {
        $parentId = null;
        $page = null;

        foreach (explode(Page::ROUTE_KEY_SEPARATOR, (string) $key) as $segment) {
            $query = static::getRecordRouteBindingEloquentQuery();

            if ($modifyQuery) {
                $query = $modifyQuery($query) ?? $query;
            }

            $query = $parentId === null ? $query->whereNull('parent_id') : $query->where('parent_id', $parentId);

            $page = preg_match('/^p(\d+)$/', $segment, $found) === 1
                ? $query->whereKey((int) $found[1])->first()
                : $query->whereHas('translations', fn (Builder $rows) => $rows->where('locale', config('locales.default'))->where('slug', $segment))->first();

            if ($page === null) {
                return $parentId === null ? static::resolveByPublicId((string) $key, $modifyQuery) : null;
            }

            $parentId = $page->getKey();
        }

        return $page;
    }

    /** Eski ULID adresleri ve Livewire kayıt yenilemesi için yedek çözüm. */
    protected static function resolveByPublicId(string $key, ?Closure $modifyQuery): ?Model
    {
        $query = static::getRecordRouteBindingEloquentQuery();

        if ($modifyQuery) {
            $query = $modifyQuery($query) ?? $query;
        }

        return $query->where('public_id', $key)->first();
    }
}
