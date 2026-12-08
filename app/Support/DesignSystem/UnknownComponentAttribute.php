<?php

namespace App\Support\DesignSystem;

use InvalidArgumentException;

/** Bir bileşene, sözleşmesindeki bir özelliğin yazım hatası olduğu anlaşılan nitelik verildi (`varient` yerine `variant`). */
final class UnknownComponentAttribute extends InvalidArgumentException
{
    public static function make(string $component, string $attribute, string $suggestion): self
    {
        return new self("{$component}: unknown attribute \"{$attribute}\"; did you mean \"{$suggestion}\"?");
    }
}
