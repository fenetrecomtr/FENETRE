<?php

namespace App\Support\Seo\Enums;

/** Dosya içeriğinin kaynağı: elle, otomatik veya otomatik gövde + elle ek. */
enum TextFileMode: string
{
    case Manual = 'manual';
    case Generated = 'generated';
    case GeneratedPlusManual = 'generated_plus_manual';

    public function label(): string
    {
        return __('seo.files.modes.'.$this->value);
    }

    public function usesGenerator(): bool
    {
        return $this !== self::Manual;
    }
}
