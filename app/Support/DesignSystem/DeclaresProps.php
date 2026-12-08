<?php

namespace App\Support\DesignSystem;

/**
 * Manifest sağlayıcılarının ortak prop kurucuları: sözleşme dosyaları yalnız bildirimi yazar, kurucu tekrarı burada durur.
 */
trait DeclaresProps
{
    private static function string(string $name, ?string $default = null): ComponentProp
    {
        return new ComponentProp($name, 'string', default: $default);
    }

    private static function required(string $name): ComponentProp
    {
        return new ComponentProp($name, 'string', required: true);
    }

    private static function bool(string $name, bool $default): ComponentProp
    {
        return new ComponentProp($name, 'bool', default: $default);
    }

    /** @param  array<mixed>|null  $default */
    private static function array(string $name, ?array $default = []): ComponentProp
    {
        return new ComponentProp($name, 'array', default: $default);
    }
}
