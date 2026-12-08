<?php

namespace App\Models\Cms;

use App\Models\Concerns\HasCleanTranslations;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Soru ve cevap (dil başına). Sorusu olmayan dilde öğe gösterilmez. Cevap kısıtlı zengin metindir. */
#[Fillable(['group_id', 'question', 'answer', 'sort_order', 'is_featured', 'is_active'])]
class FaqItem extends Model
{
    use BumpsSeoEpoch, HasCleanTranslations;

    protected $table = 'cms_faq_items';

    /** @var list<string> */
    public array $translatable = ['question', 'answer'];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<FaqGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(FaqGroup::class, 'group_id');
    }
}
