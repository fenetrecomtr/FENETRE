<?php

namespace App\Support\Shortcuts;

/** Yardım penceresinde kısayolların gruplandığı kategoriler (gösterim sırası bildirim sırasıdır). */
enum ShortcutCategory: string
{
    case General = 'general';
    case Navigation = 'navigation';
    case Records = 'records';

    public function label(): string
    {
        return __("shortcuts.categories.{$this->value}");
    }
}
