<?php

namespace App\Support\DesignSystem;

use InvalidArgumentException;

/** Bir bileşene sözleşmesinde olmayan varyant, boyut ya da seçenek verildi (çoğunlukla yazım hatası). */
final class UnknownComponentValue extends InvalidArgumentException
{
    /** @param  list<string>  $allowed */
    public static function make(string $component, string $axis, string $value, array $allowed): self
    {
        return new self("{$component}: unknown {$axis} \"{$value}\"; allowed: ".implode(', ', $allowed).'.');
    }
}
