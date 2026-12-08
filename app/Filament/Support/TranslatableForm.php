<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * Çok dilli alanlar için her desteklenen dile bir sekme üretir.
 * Alan adları `alan.dil` biçimindedir (örn. name.tr); varsayılan dil zorunludur.
 */
final class TranslatableForm
{
    /**
     * @param  array<string, string>  $fields  alan => 'text'|'textarea'
     * @param  array<string, string>  $labels  alan => etiket
     */
    public static function tabs(array $fields, array $labels): Tabs
    {
        $default = config('locales.default');
        $tabs = [];

        foreach (config('locales.supported') as $locale => $language) {
            $components = [];

            foreach ($fields as $field => $type) {
                $component = $type === 'textarea' ? Textarea::make("{$field}.{$locale}")->rows(3) : TextInput::make("{$field}.{$locale}")->maxLength(150);

                $component->label($labels[$field]);

                if ($locale === $default && $field === array_key_first($fields)) {
                    $component->required();
                }

                $components[] = $component;
            }

            $tabs[] = Tab::make($language)->schema($components);
        }

        return Tabs::make('translations')->tabs($tabs);
    }
}
