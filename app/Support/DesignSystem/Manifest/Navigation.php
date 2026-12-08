<?php

namespace App\Support\DesignSystem\Manifest;

use App\Support\DesignSystem\ComponentContract;
use App\Support\DesignSystem\ComponentProp;
use App\Support\DesignSystem\ComponentStatus;
use App\Support\DesignSystem\DeclaresProps;
use App\Support\DesignSystem\NavigationStyle;
use App\Support\DesignSystem\ProvidesComponentContracts;

/** Gezinme ve sayfa kabuğu bileşenlerinin sözleşmeleri (üst çubuk, menüler, sekme çubuğu, alt bilgi, bantlar). */
final class Navigation implements ProvidesComponentContracts
{
    use DeclaresProps;

    public static function contracts(): array
    {
        return [
            new ComponentContract('x-ui.app-shell', ComponentStatus::Stable, '1.0', slots: ['sidebar', 'default']),
            new ComponentContract('x-ui.header', ComponentStatus::Stable, '1.0',
                props: [
                    self::list('items'), new ComponentProp('mobileItems', 'array'), self::string('home', '/'), self::string('brandLabel'),
                    self::string('label'), self::bool('sticky', true),
                ],
                slots: ['brand', 'actions', 'mobile'],
                keyboard: ['ArrowLeft / ArrowRight' => 'move-items', 'Home / End' => 'first-last-item', 'ArrowDown' => 'open-submenu', 'ArrowUp / ArrowDown (panel)' => 'move-in-panel', 'Escape' => 'close-hover']),
            new ComponentContract('x-ui.mobile-menu', ComponentStatus::Stable, '1.0',
                props: [self::list('items'), self::string('label')],
                slots: ['default'],
                keyboard: ['Tab / Shift+Tab' => 'cycle-brand-menu', 'Escape' => 'close-mobile']),
            new ComponentContract('x-ui.nav-item', ComponentStatus::Stable, '1.0',
                props: [new ComponentProp('item', 'array', required: true)]),
            new ComponentContract('x-ui.nav.link', ComponentStatus::Stable, '1.0',
                props: [new ComponentProp('item', 'array'), self::string('href'), new ComponentProp('current', 'bool'), new ComponentProp('external', 'bool')],
                slots: ['default']),
            new ComponentContract('x-ui.nav.icon', ComponentStatus::Stable, '1.0',
                props: [self::string('name'), self::string('variant', 'o'), self::string('size', 'md')]),
            new ComponentContract('x-ui.tab-bar', ComponentStatus::Stable, '1.0',
                props: [self::list('items'), self::list('more'), new ComponentProp('maxVisible', 'int', default: 5), self::string('label'), self::string('moreLabel')],
                keyboard: ['ArrowDown' => 'open-submenu', 'ArrowUp / ArrowDown (panel)' => 'move-in-panel', 'Escape' => 'close-more']),
            new ComponentContract('x-ui.footer', ComponentStatus::Stable, '1.0',
                props: [
                    self::list('columns'), self::list('legal'), self::list('social'), self::string('description'), self::string('copyright'),
                    self::string('label'), ComponentProp::option('variant', NavigationStyle::footer()),
                ],
                slots: ['brand', 'aside', 'bottom']),
            new ComponentContract('x-ui.sidebar', ComponentStatus::Stable, '1.0',
                props: [self::list('sections'), self::string('label')],
                slots: ['header', 'footer']),
            new ComponentContract('x-ui.language-switcher', ComponentStatus::Stable, '1.0',
                props: [
                    self::list('items'), ComponentProp::option('variant', NavigationStyle::languageSwitcher()), self::string('remember'),
                    new ComponentProp('placement', 'enum', NavigationStyle::LANGUAGE_PLACEMENTS, 'bottom'),
                    new ComponentProp('align', 'enum', NavigationStyle::LANGUAGE_ALIGNS, 'end'), self::string('label'),
                ],
                keyboard: ['ArrowDown' => 'open-submenu', 'ArrowUp / ArrowDown (panel)' => 'move-in-panel', 'Home / End' => 'first-last-item', 'Escape' => 'close-menu-return']),
            new ComponentContract('x-ui.language-suggestion', ComponentStatus::Stable, '1.0',
                props: [self::list('items'), new ComponentProp('cookie', 'string', required: true), new ComponentProp('default', 'string', required: true), self::bool('preview', false)]),
            new ComponentContract('x-ui.consent-banner', ComponentStatus::Stable, '1.0',
                props: [
                    new ComponentProp('cookie', 'string', required: true), self::string('policyHref'), new ComponentProp('title', 'string', required: true),
                    new ComponentProp('description', 'string', required: true), new ComponentProp('accept', 'string', required: true),
                    new ComponentProp('decline', 'string', required: true), self::string('policy'), self::bool('preview', false),
                ],
                slots: ['title', 'description'],
                events: ['window ds:consent {status: granted | denied}' => 'emits', '[data-consent-open] click' => 'listens'],
                keyboard: ['Escape' => 'close-consent']),
            new ComponentContract('x-ui.install-prompt', ComponentStatus::Stable, '1.0',
                props: [self::string('name'), self::string('icon')],
                events: ['window ds:install-available' => 'both']),
            new ComponentContract('x-ui.status-banner', ComponentStatus::Stable, '1.0'),
            new ComponentContract('x-ui.announcement-bar', ComponentStatus::Stable, '1.0',
                props: [
                    new ComponentProp('text', 'string', required: true), self::string('href'), self::string('target'), self::string('rel'),
                    self::bool('dismissible', false), self::string('announcementId', ''), self::string('label'), self::string('dismissLabel'),
                ]),
            new ComponentContract('x-ui.brand', ComponentStatus::Stable, '2.0',
                props: [new ComponentProp('name', 'string', required: true), self::string('logo'), self::bool('decorative', false)]),
            new ComponentContract('x-ui.skip-link', ComponentStatus::Stable, '1.0',
                props: [self::string('target', 'main')], slots: ['default']),
        ];
    }

    private static function list(string $name): ComponentProp
    {
        return new ComponentProp($name, 'array', default: []);
    }
}
