<?php

namespace App\Models\Cms;

use App\Enums\Cms\RedirectStatus;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Site\Routing\PathNormalizer;
use App\Site\Routing\RedirectTargetValidator;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\RedirectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Elle tanımlanan yönlendirme (veya 410). Kaynak yol dil köküne göredir; kapsam `*` tüm dilleri kapsar.
 * Kaydedilirken kaynak yol normalleştirilir, hedef güvenlik kurallarına göre doğrulanır.
 *
 * @property string $locale_scope
 * @property string $from_path
 * @property string|null $to_url
 * @property RedirectStatus $status_code
 */
#[Fillable(['locale_scope', 'from_path', 'to_url', 'status_code', 'is_active', 'note'])]
#[UseFactory(RedirectFactory::class)]
class Redirect extends Model
{
    /** @use HasFactory<RedirectFactory> */
    use BumpsSeoEpoch, HasFactory, LogsModelActivity, TracksAuthors;

    protected $table = 'cms_redirects';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['locale_scope', 'from_path', 'to_url', 'status_code', 'is_active'];

    protected $attributes = ['locale_scope' => '*', 'status_code' => 301, 'is_active' => true];

    protected function casts(): array
    {
        return [
            'status_code' => RedirectStatus::class,
            'is_active' => 'boolean',
            'last_hit_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $redirect): void {
            $redirect->from_path = PathNormalizer::normalize((string) $redirect->from_path);
            app(RedirectTargetValidator::class)->assertValid($redirect);
        });
    }

    /** İsabeti sayar; eşzamanlı isteklerde sayaç kaybolmasın diye tek güncelleme sorgusu kullanır. */
    public function recordHit(): void
    {
        static::query()->whereKey($this->getKey())->update([
            'hits' => DB::raw('hits + 1'),
            'last_hit_at' => now(),
        ]);
    }
}
