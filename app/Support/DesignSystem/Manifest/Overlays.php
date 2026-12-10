<?php

namespace App\Support\DesignSystem\Manifest;

use App\Support\DesignSystem\ButtonStyle;
use App\Support\DesignSystem\ComponentContract;
use App\Support\DesignSystem\ComponentProp;
use App\Support\DesignSystem\ComponentStatus;
use App\Support\DesignSystem\DeclaresProps;
use App\Support\DesignSystem\OverlayStyle;
use App\Support\DesignSystem\ProvidesComponentContracts;

/**
 * Katman bileşenlerinin sözleşmeleri (pencere, yüzen panel, menü, ipucu, komut paleti, seçim listesi, toast). `reserve`:
 * bileşen hazır ve sınanır ama ürün sayfalarında henüz kullanılmıyor.
 */
final class Overlays implements ProvidesComponentContracts
{
    use DeclaresProps;

    private const DIALOG_KEYS = ['Escape' => 'close-dialog', 'Tab / Shift+Tab' => 'trap-focus'];

    private const MENU_KEYS = ['ArrowDown / ArrowUp' => 'move-items', 'Home / End' => 'first-last-item', '{letter}' => 'typeahead', 'Escape' => 'close-return', 'Tab' => 'close-advance'];

    private const SELECT_KEYS = ['ArrowDown / ArrowUp / Home / End / {letter}' => 'open-match', 'Enter / Space' => 'select-option', 'Escape' => 'close-return'];

    public static function contracts(): array
    {
        return [
            new ComponentContract('x-ui.overlay-trigger', ComponentStatus::Stable, '1.0',
                props: [
                    self::required('for'), new ComponentProp('type', 'enum', OverlayStyle::TRIGGER_TYPES, OverlayStyle::TRIGGER_TYPES[0]),
                    new ComponentProp('variant', 'enum', ButtonStyle::VARIANTS), ComponentProp::option('size', ButtonStyle::variants()),
                ],
                slots: ['default']),
            new ComponentContract('x-ui.dialog', ComponentStatus::Stable, '1.0',
                props: [
                    self::required('id'), self::string('title'), self::string('description'),
                    ComponentProp::option('size', OverlayStyle::dialog()), new ComponentProp('side', 'enum', OverlayStyle::SHEET_SIDES),
                    new ComponentProp('role', 'enum', OverlayStyle::dialog()->variants, 'dialog'), self::bool('dismissible', true), self::bool('escapable', true),
                    self::bool('adaptive', false), self::bool('open', false),
                ],
                slots: ['default', 'title', 'description', 'footer'],
                keyboard: self::DIALOG_KEYS),
            new ComponentContract('x-ui.alert-dialog', ComponentStatus::Stable, '1.0',
                props: [
                    self::required('id'), self::string('title'), self::string('description'), ComponentProp::option('variant', OverlayStyle::alertDialog()),
                    self::string('confirm'), self::string('cancel'), self::string('href'), self::string('form'),
                ],
                slots: ['default', 'title', 'description'],
                keyboard: self::DIALOG_KEYS),
            new ComponentContract('x-ui.sheet', ComponentStatus::Reserve, '1.0',
                props: [
                    self::required('id'), new ComponentProp('side', 'enum', OverlayStyle::SHEET_SIDES, 'right'), self::string('title'),
                    self::string('description'), self::bool('dismissible', true), self::bool('escapable', true), self::bool('adaptive', false), self::bool('open', false),
                ],
                slots: ['default', 'title', 'description', 'footer'],
                keyboard: self::DIALOG_KEYS),
            new ComponentContract('x-ui.popover', ComponentStatus::Reserve, '1.0',
                props: self::floating(),
                slots: ['default', 'trigger'],
                keyboard: ['Enter / Space' => 'open-panel', 'Escape' => 'close-return', 'Tab' => 'leave-panel']),
            new ComponentContract('x-ui.floating.trigger', ComponentStatus::Stable, '2.0',
                props: [
                    self::required('id'), self::required('target'), new ComponentProp('popup', 'enum', OverlayStyle::POPUPS, 'dialog'),
                    self::string('base', 'ui-popover-trigger'), self::string('variant'), self::string('size', 'md'), self::bool('chevron', false),
                    self::string('label'), new ComponentProp('extra', 'array', default: []),
                ],
                slots: ['default']),
            new ComponentContract('x-ui.dropdown-menu', ComponentStatus::Stable, '1.0',
                props: self::floating(),
                slots: ['default', 'trigger'],
                keyboard: self::MENU_KEYS),
            new ComponentContract('x-ui.dropdown-item', ComponentStatus::Stable, '1.0',
                props: [self::string('href'), self::string('icon'), ComponentProp::option('variant', OverlayStyle::menuItem()), self::bool('disabled', false), self::string('shortcut')],
                slots: ['default']),
            new ComponentContract('x-ui.dropdown-label', ComponentStatus::Reserve, '1.0', slots: ['default']),
            new ComponentContract('x-ui.dropdown-separator', ComponentStatus::Reserve, '1.0'),
            new ComponentContract('x-ui.tooltip', ComponentStatus::Reserve, '1.0',
                props: [self::required('text'), new ComponentProp('placement', 'enum', OverlayStyle::TOOLTIP_PLACEMENTS, 'top'), self::string('id')],
                slots: ['default', 'trigger'],
                keyboard: ['Escape' => 'close-tooltip']),
            new ComponentContract('x-ui.hover-card', ComponentStatus::Reserve, '1.0',
                props: [new ComponentProp('placement', 'enum', OverlayStyle::HOVER_CARD_PLACEMENTS, 'bottom'), new ComponentProp('align', 'enum', OverlayStyle::HOVER_CARD_ALIGNS, 'start')],
                slots: ['default', 'trigger'],
                keyboard: ['{focus}' => 'open-on-focus', 'Escape' => 'close']),
            new ComponentContract('x-ui.command-palette', ComponentStatus::Stable, '1.0',
                props: [
                    self::required('action'), self::string('suggest'), self::string('name', 'q'), new ComponentProp('minChars', 'int', default: 2),
                    self::string('id', 'command-palette'), self::bool('trigger', true),
                ],
                slots: ['default', 'trigger'],
                events: ['[data-ui-command-open] click' => 'listens'],
                keyboard: ['Ctrl+K / Meta+K' => 'open-palette', 'ArrowDown / ArrowUp' => 'move-results', 'Enter' => 'go-result', 'Escape' => 'close-return']),
            new ComponentContract('x-ui.command-group', ComponentStatus::Stable, '1.0',
                props: [self::string('heading')], slots: ['default']),
            new ComponentContract('x-ui.command-item', ComponentStatus::Stable, '1.0',
                props: [self::required('href'), self::string('icon'), self::string('hint')], slots: ['default']),
            new ComponentContract('x-ui.select-menu', ComponentStatus::Reserve, '1.0',
                props: [
                    self::string('name'), self::string('id'), self::string('value'), new ComponentProp('options', 'array', default: []),
                    new ComponentProp('disabledValues', 'array', default: []), self::string('placeholder'), self::bool('searchable', false),
                    ComponentProp::option('size', OverlayStyle::selectMenu()), self::bool('invalid', false), self::bool('disabled', false), self::bool('required', false),
                ],
                slots: ['default'],
                events: ['select: input, change' => 'emits'],
                keyboard: self::SELECT_KEYS),
            new ComponentContract('x-ui.combobox', ComponentStatus::Reserve, '1.0',
                props: [
                    self::string('name'), self::string('id'), self::string('value'), new ComponentProp('options', 'array', default: []),
                    new ComponentProp('disabledValues', 'array', default: []), self::string('placeholder'),
                    ComponentProp::option('size', OverlayStyle::selectMenu()), self::bool('invalid', false), self::bool('disabled', false), self::bool('required', false),
                ],
                slots: ['default'],
                keyboard: self::SELECT_KEYS),
            new ComponentContract('x-ui.toast', ComponentStatus::Reserve, '1.0',
                props: [
                    ComponentProp::option('variant', OverlayStyle::toast()), self::string('title'), self::string('description'),
                    new ComponentProp('duration', 'int'), new ComponentProp('action', 'array'), self::bool('template', false),
                ]),
            new ComponentContract('x-ui.toaster', ComponentStatus::Reserve, '1.0',
                props: [new ComponentProp('toasts', 'array', default: [])],
                events: ['ui:toast {variant, title, description, duration, action: {label, href}}' => 'listens'],
                keyboard: ['F8' => 'toast-region']),
        ];
    }

    /** @return list<ComponentProp> Popover ve açılır menünün ortak özellikleri. */
    private static function floating(): array
    {
        return [
            self::required('id'), new ComponentProp('placement', 'enum', OverlayStyle::FLOATING_PLACEMENTS, 'bottom-start'),
            self::string('label'), self::string('variant'), self::string('size', 'md'), self::bool('chevron', false),
        ];
    }
}
