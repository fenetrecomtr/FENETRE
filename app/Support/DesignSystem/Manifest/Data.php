<?php

namespace App\Support\DesignSystem\Manifest;

use App\Support\DesignSystem\ComponentContract;
use App\Support\DesignSystem\ComponentProp;
use App\Support\DesignSystem\ComponentStatus;
use App\Support\DesignSystem\DataVariants;
use App\Support\DesignSystem\DeclaresProps;
use App\Support\DesignSystem\ProvidesComponentContracts;
use App\Support\DesignSystem\SectionHeading;

/**
 * Veri ve içerik bileşenlerinin sözleşmeleri (kart, tablo, istatistik, listeler, açılır alanlar, sekme, ilerleme, sayfalama,
 * metin ve başlık yardımcıları, plan ve durum izleyici). İzinli değerler `DataVariants`'tan okunur; burada ikinci kez yazılmaz.
 */
final class Data implements ProvidesComponentContracts
{
    use DeclaresProps;

    public static function contracts(): array
    {
        return [...self::surfaces(), ...self::collections(), ...self::disclosure(), ...self::text(), ...self::commerce()];
    }

    /** @return list<ComponentContract> */
    private static function surfaces(): array
    {
        return [
            self::stable('x-ui.card',
                props: [self::variant('card'), self::size('card'), self::option('as', 'card.as'), self::string('href'), self::bool('interactive', false)],
                slots: ['default']),
            self::stable('x-ui.card.header', slots: ['default']),
            self::stable('x-ui.card.title', props: [self::option('as', 'card.title.as'), self::string('href')], slots: ['default']),
            self::stable('x-ui.card.description', slots: ['default']),
            self::stable('x-ui.card.content', slots: ['default']),
            self::stable('x-ui.card.footer', slots: ['default']),
            self::stable('x-ui.card.media',
                props: [self::string('src'), self::string('alt', ''), new ComponentProp('width', 'int'), new ComponentProp('height', 'int')],
                slots: ['default']),
            self::stable('x-ui.table',
                props: [self::variant('table'), self::size('table'), self::option('responsive', 'table.responsive'), self::string('label'), self::bool('stickyHeader', false), self::bool('busy', false)],
                slots: ['default'], keyboard: ['Tab' => 'focus-region', '{arrows}' => 'scroll-region']),
            self::stable('x-ui.table.caption', props: [self::bool('srOnly', false)], slots: ['default']),
            self::stable('x-ui.table.header', slots: ['default']),
            self::stable('x-ui.table.body', slots: ['default']),
            self::reserve('x-ui.table.footer', slots: ['default']),
            self::stable('x-ui.table.row', props: [self::bool('selected', false)], slots: ['default']),
            self::stable('x-ui.table.head',
                props: [self::option('align', 'table.head.align'), self::bool('numeric', false), new ComponentProp('sort', 'enum', DataVariants::allowed('table.head.sort')), self::string('href')],
                slots: ['default'], keyboard: ['Enter' => 'follow-sort']),
            self::stable('x-ui.table.cell',
                props: [self::option('align', 'table.cell.align'), self::bool('header', false), self::string('label'), self::bool('numeric', false), self::bool('truncate', false)],
                slots: ['default']),
            self::reserve('x-ui.table.empty', props: [new ComponentProp('colspan', 'int', default: 1)], slots: ['default']),
            self::reserve('x-ui.table.loading',
                props: [new ComponentProp('columns', 'int', required: true), new ComponentProp('rows', 'int', default: 3)]),
            self::reserve('x-ui.table.error',
                props: [new ComponentProp('colspan', 'int', required: true), self::string('message'), self::string('href')],
                slots: ['actions']),
            self::stable('x-ui.stat',
                props: [
                    self::required('label'), self::required('value'), self::string('description'), self::string('delta'), self::option('trend', 'stat.trend', nullable: true), self::option('sentiment', 'stat.sentiment', nullable: true),
                    self::string('icon'), self::variant('stat'), self::option('tone', 'stat.tone', nullable: true), self::bool('dimmed', false),
                ]),
            self::stable('x-ui.stat.group',
                props: [new ComponentProp('columns', 'enum', DataVariants::allowed('stat.group.columns'), '3')], slots: ['default']),
        ];
    }

    /** @return list<ComponentContract> */
    private static function collections(): array
    {
        return [
            self::stable('x-ui.list',
                props: [self::variant('list'), self::option('marker', 'list.marker'), self::string('markerIcon'), self::size('list')],
                slots: ['default']),
            self::stable('x-ui.list.item',
                props: [self::string('title'), self::string('description'), self::string('icon'), self::string('avatar'), self::string('avatarName'), self::string('meta'), self::string('href'), self::bool('current', false)],
                slots: ['default', 'meta']),
            self::reserve('x-ui.list.loading', props: [new ComponentProp('rows', 'int', default: 3)]),
            self::reserve('x-ui.list.error',
                props: [self::string('message'), self::string('href')], slots: ['actions']),
            self::reserve('x-ui.cell-grid', props: [self::option('columns', 'cell-grid.columns')], slots: ['default']),
            self::reserve('x-ui.cell-grid.cell', slots: ['default']),
            self::stable('x-ui.description-list', props: [self::variant('description-list'), self::size('description-list')],
                slots: ['default']),
            self::stable('x-ui.description-list.item', props: [self::required('term')], slots: ['default']),
            self::stable('x-ui.contact-list', props: [self::variant('contact-list')], slots: ['default']),
            self::stable('x-ui.contact-list.item', props: [self::required('icon'), self::required('label')], slots: ['default']),
            self::stable('x-ui.tag-list',
                props: [self::array('items'), self::variant('tag-list'), self::size('tag-list'), self::string('label')], slots: ['default']),
            self::stable('x-ui.tag-list.item', props: [self::string('href'), new ComponentProp('count', 'int'), self::variant('tag-list'), self::size('tag-list')], slots: ['default']),
            self::stable('x-ui.pagination',
                props: [
                    new ComponentProp('paginator', 'object'), new ComponentProp('current', 'int', default: 1), new ComponentProp('last', 'int', default: 1),
                    self::string('href'), self::variant('pagination'), self::size('pagination'), self::string('label'), self::bool('showRange', false),
                ],
                keyboard: ['Tab' => 'move-pages']),
            self::stable('x-ui.timeline', props: [self::variant('timeline'), self::size('timeline'), self::string('label')], slots: ['default']),
            self::stable('x-ui.timeline.item',
                props: [
                    self::required('title'), self::string('description'), self::string('time'), self::string('datetime'),
                    new ComponentProp('status', 'enum', DataVariants::allowed('timeline.item.status'), 'default'), self::string('icon'),
                ],
                slots: ['default']),
        ];
    }

    /** @return list<ComponentContract> */
    private static function disclosure(): array
    {
        return [
            self::stable('x-ui.accordion', props: [self::variant('accordion'), self::string('group')],
                slots: ['default'], keyboard: ['Enter / Space' => 'toggle-item', 'ArrowUp / ArrowDown / Home / End' => 'move-headers']),
            self::stable('x-ui.accordion.item',
                props: [self::required('title'), self::bool('open', false), self::string('icon'), self::option('as', 'accordion.item.as', nullable: true)],
                slots: ['default']),
            self::stable('x-ui.collapsible', props: [self::bool('open', false), self::string('group')],
                slots: ['trigger', 'default'], keyboard: ['Enter / Space' => 'toggle']),
            self::reserve('x-ui.faq',
                props: [self::array('items'), new ComponentProp('variant', 'enum', DataVariants::for('accordion')->variants, 'default'), self::string('group'), new ComponentProp('open', 'int')]),
            self::reserve('x-ui.tabs',
                props: [self::required('name'), self::string('value'), self::variant('tabs'), self::size('tabs')], slots: ['default'],
                keyboard: ['ArrowLeft / ArrowRight' => 'move-tabs', 'Home / End' => 'first-last-tab', 'Tab' => 'focus-panel']),
            self::reserve('x-ui.tabs.list', props: [self::required('label')], slots: ['default']),
            self::reserve('x-ui.tabs.trigger', props: [self::required('tab'), self::string('icon'), new ComponentProp('count', 'int'), self::bool('disabled', false)], slots: ['default']),
            self::reserve('x-ui.tabs.panel', props: [self::required('tab')], slots: ['default']),
            self::stable('x-ui.progress',
                props: [new ComponentProp('value', 'int'), new ComponentProp('max', 'int', default: 100), self::string('label'), self::string('id'), self::bool('showValue', false), self::string('valueText'), self::variant('progress'), self::size('progress')]),
            self::stable('x-ui.table-of-contents',
                props: [self::array('items'), self::string('title'), self::bool('collapsible', false), self::bool('sticky', false), self::variant('table-of-contents')],
                keyboard: ['Enter / Space' => 'toggle-summary']),
        ];
    }

    /** @return list<ComponentContract> */
    private static function text(): array
    {
        return [
            self::stable('x-ui.heading',
                props: [new ComponentProp('level', 'int', default: 2), new ComponentProp('size', 'enum', DataVariants::for('heading')->sizes), self::option('tone', 'heading.tone')],
                slots: ['default']),
            self::stable('x-ui.text', props: [self::variant('text'), self::option('as', 'text.as'), self::option('tone', 'text.tone')],
                slots: ['default']),
            self::stable('x-ui.link',
                props: [self::required('href'), self::variant('link'), self::bool('external', false), self::bool('current', false), self::bool('hit', false)],
                slots: ['default'], keyboard: ['Enter' => 'follow-link']),
            self::stable('x-ui.anchor',
                props: [self::string('href'), self::bool('current', false), self::bool('external', false), self::bool('icon', false)], slots: ['default']),
            self::stable('x-ui.breadcrumb', props: [self::array('items'), self::option('separator', 'breadcrumb.separator'), self::string('label')]),
            self::stable('x-ui.page-header',
                props: [
                    self::required('title'), self::string('description'), self::string('eyebrow'), self::string('eyebrowNote'), self::array('breadcrumbs'), self::string('breadcrumbLabel'), self::variant('page-header'),
                    self::option('align', 'page-header.align'), self::option('as', 'page-header.as'),
                ],
                slots: ['meta', 'actions', 'media']),
            self::stable('x-ui.iso-scene', props: [self::option('layout', 'iso-scene.layout'), self::string('core'), new ComponentProp('nodes', 'array', default: [])]),
            self::stable('x-ui.system-map', props: [self::string('core'), new ComponentProp('nodes', 'array', default: []), new ComponentProp('labels', 'array', default: []), self::string('label')]),
            self::stable('x-ui.section-head',
                props: [
                    self::required('title'), self::string('description'), new ComponentProp('level', 'int', default: 2), new ComponentProp('size', 'enum', DataVariants::for('heading')->sizes),
                    self::string('id'), self::option('actionAlign', 'section-head.actionAlign'),
                ]),
            self::stable('x-ui.post-meta',
                props: [new ComponentProp('published', 'date'), new ComponentProp('updated', 'date'), new ComponentProp('minutes', 'int'), self::size('post-meta')],
                slots: ['default']),
            self::stable('x-ui.prose', props: [self::size('prose'), self::bool('measure', false)], slots: ['default']),
            self::stable('x-ui.quote',
                props: [self::string('author'), self::string('role'), self::string('cite'), new ComponentProp('avatar', 'string|bool'), self::variant('quote')], slots: ['default']),
            self::stable('x-ui.callout', props: [self::variant('callout'), self::string('title'), self::string('icon')],
                slots: ['default']),
            self::stable('x-ui.code-block',
                props: [self::string('code'), self::string('language'), self::string('title'), self::bool('copy', true), self::bool('wrap', false)],
                slots: ['default'], keyboard: ['Tab' => 'focus-code']),
        ];
    }

    /** @return list<ComponentContract> */
    private static function commerce(): array
    {
        return [
            self::stable('x-ui.price',
                props: [self::string('amount'), self::string('value'), self::string('period'), self::string('note'), self::string('ask'), self::string('compareAt'), self::size('price')]),
            self::stable('x-ui.plan',
                props: [
                    self::required('name'), self::string('description'), self::option('layout', 'plan.layout'), self::bool('featured', false), self::string('featuredLabel'),
                    new ComponentProp('headingTag', 'enum', SectionHeading::TAGS, 'h3'),
                ],
                slots: ['default', 'price', 'actions']),
            self::stable('x-ui.plan.group',
                props: [self::option('layout', 'plan.group.layout')], slots: ['default']),
            self::stable('x-ui.plan.features',
                props: [self::array('items'), self::required('label'), self::string('more'), new ComponentProp('limit', 'int')]),
            self::stable('x-ui.tracker',
                props: [self::required('label'), self::array('days'), self::string('summary'), self::string('start'), self::string('end'), self::bool('legend', false)],
                keyboard: ['Tab' => 'focus-list', 'ArrowLeft / ArrowRight / Home / End' => 'move-days']),
        ];
    }

    /**
     * @param  list<ComponentProp>  $props
     * @param  list<string>  $slots
     * @param  array<string, string>  $keyboard
     */
    private static function stable(string $name, array $props = [], array $slots = [], array $keyboard = []): ComponentContract
    {
        return new ComponentContract($name, ComponentStatus::Stable, '2.0', $props, $slots, keyboard: $keyboard);
    }

    /**
     * Envanterde tutulan, henüz hiçbir site sayfasının kullanmadığı bileşen.
     *
     * @param  list<ComponentProp>  $props
     * @param  list<string>  $slots
     * @param  array<string, string>  $keyboard
     */
    private static function reserve(string $name, array $props = [], array $slots = [], array $keyboard = []): ComponentContract
    {
        return new ComponentContract($name, ComponentStatus::Reserve, '2.0', $props, $slots, keyboard: $keyboard);
    }

    private static function variant(string $component): ComponentProp
    {
        return ComponentProp::option('variant', DataVariants::for($component));
    }

    private static function size(string $component): ComponentProp
    {
        return ComponentProp::option('size', DataVariants::for($component));
    }

    /** Ek seçenek ekseninden özellik; nullable ise varsayılanı yoktur. */
    private static function option(string $name, string $axis, bool $nullable = false): ComponentProp
    {
        $allowed = DataVariants::allowed($axis);

        return new ComponentProp($name, 'enum', $allowed, $nullable ? null : $allowed[0]);
    }
}
