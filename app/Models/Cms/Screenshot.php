<?php

namespace App\Models\Cms;

use App\Enums\Cms\ScreenshotArea;
use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\Module;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\ScreenshotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/** Ürün ekran görüntüsü: görsel medya koleksiyonunda, yazı ve alternatif metin dil başına burada. */
#[Fillable(['key', 'area', 'module_id', 'caption', 'alt', 'sort_order', 'is_active'])]
#[UseFactory(ScreenshotFactory::class)]
class Screenshot extends Model implements HasMedia
{
    /** @use HasFactory<ScreenshotFactory> */
    use BumpsSeoEpoch, HasCleanTranslations, HasFactory, HasPublicId, InteractsWithMedia, LogsModelActivity, SoftDeletes, TracksAuthors;

    /** Görsellerin medya koleksiyonu adı. */
    public const MEDIA_COLLECTION = 'cms-screenshots';

    protected $table = 'cms_screenshots';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['key', 'area', 'module_id', 'caption', 'alt', 'sort_order', 'is_active'];

    /** @var list<string> */
    public array $translatable = ['caption', 'alt'];

    /** @return list<string> */
    protected static function rawActivityAttributes(): array
    {
        return ['caption', 'alt'];
    }

    protected function casts(): array
    {
        return [
            'area' => ScreenshotArea::class,
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}
