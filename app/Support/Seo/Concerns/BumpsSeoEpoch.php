<?php

namespace App\Support\Seo\Concerns;

use App\Support\Seo\SeoEpoch;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * GEO/SEO çıktısına girdi olan modellere eklenir: kayıt, silme ve geri alma işlemleri `SeoEpoch` sayacını artırır.
 * Sayaç, açık bir işlem varsa işlem tamamlandıktan sonra artar; böylece okuyucular yarım veriyi önbelleğe almaz.
 * Toplu sorgu güncellemeleri model olayı üretmez; bu durumda `SeoEpoch::bump()` elle çağrılmalıdır.
 */
trait BumpsSeoEpoch
{
    public static function bootBumpsSeoEpoch(): void
    {
        $bump = static fn () => DB::afterCommit(static fn (): int => SeoEpoch::bump());

        static::saved($bump);
        static::deleted($bump);

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::registerModelEvent('restored', $bump);
            static::registerModelEvent('forceDeleted', $bump);
        }
    }
}
