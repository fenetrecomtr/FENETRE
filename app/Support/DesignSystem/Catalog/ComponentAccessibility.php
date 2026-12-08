<?php

namespace App\Support\DesignSystem\Catalog;

/**
 * Erişilebilirlik kayıtlarının dilden bağımsız, yapılandırılmış kısmı: WAI-ARIA Authoring Practices kalıbı, kök rol ve karşılanan
 * WCAG 2.2 ölçütleri. Anlatım (okuyucu ne duyar, odak nereye gider) `lang/<dil>/ds_catalog.php` içindeki `accessibility` notundadır;
 * burada yalnız teknik adlar ve ölçüt numaraları durur, bu yüzden çevrilmez. Kaydı olmayan bileşen sayfada yalnız notunu gösterir.
 */
final class ComponentAccessibility
{
    /**
     * Bileşen anahtarı (`ComponentContract::key()`) => kalıp, rol ve ölçütler.
     *
     * @var array<string, array{pattern: string, role: string|null, wcag: list<string>}>
     */
    private const RECORDS = [
        'accordion' => ['pattern' => 'Accordion', 'role' => null, 'wcag' => ['1.3.1', '2.1.1', '4.1.2']],
        'alert' => ['pattern' => 'Alert', 'role' => 'alert | status', 'wcag' => ['1.3.1', '1.4.1', '4.1.3']],
        'alert-dialog' => ['pattern' => 'Alert and Message Dialogs', 'role' => 'alertdialog', 'wcag' => ['2.1.1', '2.4.3', '4.1.2']],
        'breadcrumb' => ['pattern' => 'Breadcrumb', 'role' => 'navigation', 'wcag' => ['1.3.1', '2.4.8', '4.1.2']],
        'button' => ['pattern' => 'Button', 'role' => 'button', 'wcag' => ['2.1.1', '2.4.7', '2.5.8', '4.1.2']],
        'callout' => ['pattern' => 'Landmark (note)', 'role' => 'note', 'wcag' => ['1.3.1', '1.4.1']],
        'checkbox' => ['pattern' => 'Checkbox', 'role' => 'checkbox', 'wcag' => ['1.3.1', '3.3.2', '4.1.2']],
        'collapsible' => ['pattern' => 'Disclosure', 'role' => null, 'wcag' => ['2.1.1', '4.1.2']],
        'combobox' => ['pattern' => 'Combobox', 'role' => 'combobox', 'wcag' => ['2.1.1', '2.4.3', '4.1.2']],
        'command-palette' => ['pattern' => 'Dialog (Modal) + Listbox', 'role' => 'dialog', 'wcag' => ['2.1.1', '2.1.2', '2.4.3']],
        'dialog' => ['pattern' => 'Dialog (Modal)', 'role' => 'dialog', 'wcag' => ['2.1.1', '2.1.2', '2.4.3', '4.1.2']],
        'dropdown-menu' => ['pattern' => 'Menu Button', 'role' => 'menu', 'wcag' => ['2.1.1', '2.4.3', '4.1.2']],
        'field' => ['pattern' => 'Form labels', 'role' => null, 'wcag' => ['1.3.1', '3.3.1', '3.3.2']],
        'footer' => ['pattern' => 'Landmark (contentinfo)', 'role' => 'contentinfo', 'wcag' => ['1.3.1', '2.4.1']],
        'header' => ['pattern' => 'Landmark (banner) + Navigation', 'role' => 'banner', 'wcag' => ['1.3.1', '2.4.1', '2.4.3']],
        'hover-card' => ['pattern' => 'Tooltip (rich)', 'role' => null, 'wcag' => ['1.4.13', '2.1.1']],
        'input' => ['pattern' => 'Textbox', 'role' => 'textbox', 'wcag' => ['1.3.1', '1.3.5', '3.3.2', '4.1.2']],
        'link' => ['pattern' => 'Link', 'role' => 'link', 'wcag' => ['2.4.4', '2.4.7', '2.5.8']],
        'pagination' => ['pattern' => 'Landmark (navigation)', 'role' => 'navigation', 'wcag' => ['1.3.1', '2.4.4', '4.1.2']],
        'popover' => ['pattern' => 'Disclosure / Dialog (Non-Modal)', 'role' => null, 'wcag' => ['1.4.13', '2.1.1', '2.4.3']],
        'progress' => ['pattern' => 'Meter / Progressbar', 'role' => 'progressbar', 'wcag' => ['1.3.1', '4.1.2']],
        'radio' => ['pattern' => 'Radio Group', 'role' => 'radio', 'wcag' => ['1.3.1', '2.1.1', '4.1.2']],
        'select' => ['pattern' => 'Native select', 'role' => 'combobox | listbox', 'wcag' => ['1.3.1', '3.3.2', '4.1.2']],
        'select-menu' => ['pattern' => 'Listbox (collapsible)', 'role' => 'listbox', 'wcag' => ['2.1.1', '4.1.2']],
        'sheet' => ['pattern' => 'Dialog (Modal)', 'role' => 'dialog', 'wcag' => ['2.1.1', '2.1.2', '2.4.3', '4.1.2']],
        'skeleton' => ['pattern' => 'Busy region', 'role' => null, 'wcag' => ['4.1.3']],
        'skip-link' => ['pattern' => 'Bypass Blocks', 'role' => 'link', 'wcag' => ['2.4.1', '2.4.7']],
        'spinner' => ['pattern' => 'Status', 'role' => 'status', 'wcag' => ['4.1.3']],
        'switch' => ['pattern' => 'Switch', 'role' => 'switch', 'wcag' => ['1.3.1', '2.1.1', '4.1.2']],
        'table' => ['pattern' => 'Table', 'role' => 'table', 'wcag' => ['1.3.1', '1.4.10', '2.4.6']],
        'tabs' => ['pattern' => 'Tabs', 'role' => 'tablist', 'wcag' => ['2.1.1', '4.1.2']],
        'textarea' => ['pattern' => 'Textbox (multi-line)', 'role' => 'textbox', 'wcag' => ['1.3.1', '3.3.2', '4.1.2']],
        'toast' => ['pattern' => 'Alert / Status', 'role' => 'status | alert', 'wcag' => ['2.2.1', '4.1.3']],
        'tooltip' => ['pattern' => 'Tooltip', 'role' => 'tooltip', 'wcag' => ['1.4.13', '2.1.1']],
    ];

    /** @return array{pattern: string, role: string|null, wcag: list<string>}|null */
    public static function for(string $key): ?array
    {
        return self::RECORDS[$key] ?? null;
    }
}
