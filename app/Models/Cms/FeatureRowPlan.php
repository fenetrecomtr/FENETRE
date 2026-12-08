<?php

namespace App\Models\Cms;

use App\Enums\Cms\FeatureValueKind;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Satır x plan hücresi: değer türü ve (metin türünde) dil başına metin.
 *
 * @property FeatureValueKind $value_kind
 * @property array<string, string>|null $value_text
 */
class FeatureRowPlan extends Pivot
{
    protected $table = 'cms_feature_row_plan';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'value_kind' => FeatureValueKind::class,
            'value_text' => 'array',
        ];
    }
}
