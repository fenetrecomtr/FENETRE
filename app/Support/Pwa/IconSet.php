<?php

namespace App\Support\Pwa;

/** İkon seti sözlüğü (config/pwa.php): geçerli adlar, boyutlar ve türler. */
final class IconSet
{
    public const FAVICON_ICO = 'favicon.ico';

    /** @return array<string, array{size: int, kind: string}> */
    public static function all(): array
    {
        return config('pwa.icons');
    }

    public static function has(string $name): bool
    {
        return isset(self::all()[$name]) || $name === self::FAVICON_ICO;
    }

    /** @return array{size: int, kind: string} */
    public static function definition(string $name): array
    {
        return self::all()[$name];
    }

    /**
     * Manifestte bildirilen ikonlar.
     *
     * @return list<array{name: string, purpose: string}>
     */
    public static function manifestIcons(): array
    {
        return [
            ['name' => 'icon-192.png', 'purpose' => 'any'],
            ['name' => 'icon-512.png', 'purpose' => 'any'],
            ['name' => 'maskable-192.png', 'purpose' => 'maskable'],
            ['name' => 'maskable-512.png', 'purpose' => 'maskable'],
        ];
    }
}
