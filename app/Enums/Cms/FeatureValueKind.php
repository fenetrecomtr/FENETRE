<?php

namespace App\Enums\Cms;

/** Karşılaştırma tablosunda bir planın özellik hücresi: var, yok veya serbest metin. */
enum FeatureValueKind: string
{
    case Yes = 'yes';
    case No = 'no';
    case Text = 'text';

    public function label(): string
    {
        return __('cms.feature_value_kinds.'.$this->value);
    }
}
