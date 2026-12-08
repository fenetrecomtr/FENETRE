<?php

namespace Filament\SharpTheme;

use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\SharpTheme\View\Components\StatsOverviewWidgetStatDescriptionComponent;
use Filament\Widgets\View\Components\StatsOverviewWidgetComponent\StatComponent\DescriptionComponent;

class SharpThemePlugin implements Plugin
{
    public static function make(): static
    {
        return new static;
    }

    public function getId(): string
    {
        return 'sharp-theme';
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void
    {
        app()->bind(
            DescriptionComponent::class,
            fn (): DescriptionComponent => Filament::getCurrentPanel()?->hasPlugin($this->getId())
                ? app(StatsOverviewWidgetStatDescriptionComponent::class)
                : new DescriptionComponent,
        );
    }
}
