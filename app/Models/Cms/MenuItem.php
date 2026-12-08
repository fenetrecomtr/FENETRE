<?php

namespace App\Models\Cms;

use App\Enums\Cms\MenuItemType;
use App\Models\Concerns\HasCleanTranslations;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

/**
 * Menü öğesi; en çok iki seviye (üst öğe + alt öğe). Etiket boşsa hedef sayfanın başlığı kullanılır.
 * `url` alanı `url` türünde adres, `route` türünde rota adı taşır.
 *
 * @property MenuItemType $type
 */
#[Fillable(['menu_id', 'parent_id', 'sort_order', 'type', 'target_id', 'url', 'label', 'description', 'icon', 'is_cta', 'open_new_tab', 'is_active'])]
class MenuItem extends Model
{
    use BumpsSeoEpoch, HasCleanTranslations;

    protected $table = 'cms_menu_items';

    /** @var list<string> */
    public array $translatable = ['label', 'description'];

    protected function casts(): array
    {
        return [
            'type' => MenuItemType::class,
            'is_cta' => 'boolean',
            'open_new_tab' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (MenuItem $item): void {
            if ($item->parent_id !== null && self::query()->whereKey($item->parent_id)->whereNotNull('parent_id')->exists()) {
                throw new InvalidArgumentException(__('cms.errors.menu_depth'));
            }
        });
    }

    /** @return BelongsTo<Menu, $this> */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /** @return BelongsTo<MenuItem, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<MenuItem, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }
}
