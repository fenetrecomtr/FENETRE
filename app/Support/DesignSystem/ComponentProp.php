<?php

namespace App\Support\DesignSystem;

use LogicException;

/** Manifestteki tek bir bileşen özelliği (prop). */
final class ComponentProp
{
    /**
     * @param  string  $type  `string`, `bool`, `int`, `array`, `enum` ...
     * @param  list<string>  $allowed  `enum` için izinli değerler; serbest değerde boş
     * @param  string|int|bool|array<mixed>|null  $default
     */
    public function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly array $allowed = [],
        public readonly string|int|bool|array|null $default = null,
        public readonly bool $required = false,
    ) {
        if ($required && $default !== null) {
            throw new LogicException("Prop \"{$name}\": a required prop cannot have a default.");
        }

        if ($allowed !== [] && is_string($default) && ! in_array($default, $allowed, true)) {
            throw new LogicException("Prop \"{$name}\": default \"{$default}\" is not an allowed value.");
        }
    }

    /** Varyant/boyut sözleşmesinden seçenek özelliği (izinli değerler ikinci kez yazılmaz). */
    public static function option(string $name, ComponentVariants $variants): self
    {
        return $name === 'size'
            ? new self($name, 'enum', $variants->sizes, $variants->size(null))
            : new self($name, 'enum', $variants->variants, $variants->variant(null));
    }
}
