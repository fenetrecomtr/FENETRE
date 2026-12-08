<?php

namespace App\Models\Cms;

use App\Enums\Cms\MenuKey;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\MenuFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Sitedeki menü konumu (üst bar, alt bilgi sütunları). Konumlar tohumlanır; panelden yalnız öğeleri düzenlenir. */
#[Fillable(['key', 'name'])]
#[UseFactory(MenuFactory::class)]
class Menu extends Model
{
    /** @use HasFactory<MenuFactory> */
    use BumpsSeoEpoch, HasFactory, LogsModelActivity, TracksAuthors;

    protected $table = 'cms_menus';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['key', 'name'];

    protected function casts(): array
    {
        return ['key' => MenuKey::class];
    }

    /** @return HasMany<MenuItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort_order');
    }
}
