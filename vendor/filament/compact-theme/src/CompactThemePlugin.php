<?php

namespace Filament\CompactTheme;

use Filament\Contracts\Plugin;
use Filament\Panel;

class CompactThemePlugin implements Plugin
{
    public static function make(): static
    {
        return new static;
    }

    public function getId(): string
    {
        return 'compact-theme';
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void {}
}
