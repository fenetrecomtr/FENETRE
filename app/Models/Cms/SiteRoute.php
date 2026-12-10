<?php

namespace App\Models\Cms;

use App\Site\Routing\SiteUrlGenerator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Yayımlanan içeriğin dil başına yolu. Güncel satırlar içerikten türetilir (yeniden kurulabilir);
 * güncel olmayan satırlar eski yolların tarihçesidir ve 301 yönlendirmesinin kaynağıdır.
 */
#[Fillable(['locale', 'path', 'routable_type', 'routable_id', 'is_current'])]
class SiteRoute extends Model
{
    const UPDATED_AT = null;

    /** Yol satırı değiştiğinde adres üreticisinin istek içi belleği geçersiz kılınır (bayat adres üretilmez). */
    protected static function booted(): void
    {
        static::saved(fn () => SiteUrlGenerator::invalidate());
        static::deleted(fn () => SiteUrlGenerator::invalidate());
    }

    protected function casts(): array
    {
        return ['is_current' => 'boolean'];
    }

    /** @return MorphTo<Model, $this> */
    public function routable(): MorphTo
    {
        return $this->morphTo();
    }
}
