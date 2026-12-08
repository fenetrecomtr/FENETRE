<?php

namespace Database\Factories\Cms;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Page> */
class PageFactory extends Factory
{
    protected $model = Page::class;

    public function definition(): array
    {
        return [
            'kind' => PageKind::Standard,
            'template' => 'default',
            'sort_order' => 0,
            'noindex_default' => false,
        ];
    }

    /** Sistem sayfası: anahtarı türünden gelir (home, pricing...). */
    public function system(PageKind $kind): static
    {
        return $this->state(['kind' => $kind, 'key' => $kind->value]);
    }

    /** Üst sayfanın altında alt sayfa. */
    public function childOf(Page $parent): static
    {
        return $this->state(['parent_id' => $parent->getKey()]);
    }
}
