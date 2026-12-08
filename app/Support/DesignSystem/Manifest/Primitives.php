<?php

namespace App\Support\DesignSystem\Manifest;

use App\Support\DesignSystem\ButtonStyle;
use App\Support\DesignSystem\ComponentContract;
use App\Support\DesignSystem\ComponentProp;
use App\Support\DesignSystem\ComponentStatus;
use App\Support\DesignSystem\DeclaresProps;
use App\Support\DesignSystem\PrimitiveVariants;
use App\Support\DesignSystem\ProvidesComponentContracts;

/**
 * Temel bileşenlerin sözleşmeleri (düğme, rozet, çip, uyarı, durum, kimlik ve metin yardımcıları, yazışma). İzinli değerler
 * `ButtonStyle` ve `PrimitiveVariants`'tan okunur; burada ikinci kez yazılmaz. Form bileşenleri `Forms` dosyasındadır.
 */
final class Primitives implements ProvidesComponentContracts
{
    use DeclaresProps;

    public static function contracts(): array
    {
        return [
            new ComponentContract('x-ui.button', ComponentStatus::Stable, '1.0',
                props: [
                    ComponentProp::option('variant', ButtonStyle::variants()), ComponentProp::option('size', ButtonStyle::variants()),
                    self::string('href'), self::bool('external', false), new ComponentProp('type', 'enum', PrimitiveVariants::allowed('button.type'), 'button'), self::string('icon'), self::string('iconTrailing'),
                    self::bool('loading', false), self::bool('disabled', false), self::bool('full', false), self::string('label'), self::string('loadingTarget'),
                ],
                slots: ['default'],
                keyboard: ['Enter' => 'activate', 'Space' => 'activate-button']),
            new ComponentContract('x-ui.badge', ComponentStatus::Stable, '1.0',
                props: [
                    ComponentProp::option('variant', PrimitiveVariants::for('badge')), ComponentProp::option('size', PrimitiveVariants::for('badge')),
                    self::string('icon'), self::bool('dot', false),
                ],
                slots: ['default']),
            new ComponentContract('x-ui.chip', ComponentStatus::Stable, '1.0',
                props: [
                    ComponentProp::option('variant', PrimitiveVariants::for('chip')), ComponentProp::option('size', PrimitiveVariants::for('chip')),
                    self::string('icon'), self::string('href'), new ComponentProp('pressed', 'bool'), self::bool('current', false),
                    self::bool('removable', false), self::string('removeHref'), self::string('value'),
                ],
                slots: ['default'],
                events: ['chip-toggle' => 'emits', 'chip-remove' => 'emits'],
                keyboard: ['Enter / Space' => 'toggle-chip']),
            new ComponentContract('x-ui.chip-group', ComponentStatus::Stable, '1.0',
                props: [self::required('label'), new ComponentProp('as', 'enum', PrimitiveVariants::allowed('chip-group.as'), 'nav')], slots: ['default']),
            new ComponentContract('x-ui.alert', ComponentStatus::Stable, '1.0',
                props: [ComponentProp::option('variant', PrimitiveVariants::for('alert')), self::string('title'), self::string('icon'), self::bool('dismissible', false),
                    new ComponentProp('live', 'enum', PrimitiveVariants::allowed('alert.live'), 'auto')],
                slots: ['default']),
            new ComponentContract('x-ui.spinner', ComponentStatus::Stable, '1.0',
                props: [ComponentProp::option('size', PrimitiveVariants::for('spinner')), self::string('label'), self::bool('decorative', false)]),
            new ComponentContract('x-ui.skeleton', ComponentStatus::Reserve, '1.0',
                props: [
                    self::enum('shape', PrimitiveVariants::for('skeleton')->variants), new ComponentProp('lines', 'int', default: 1),
                    ComponentProp::option('size', PrimitiveVariants::for('skeleton')), new ComponentProp('recipe', 'enum', PrimitiveVariants::allowed('skeleton.recipe')),
                ]),
            new ComponentContract('x-ui.empty-state', ComponentStatus::Stable, '1.0',
                props: [
                    self::required('title'), self::string('description'), self::string('icon'),
                    new ComponentProp('as', 'enum', PrimitiveVariants::allowed('empty-state.as'), 'h3'),
                    new ComponentProp('variant', 'enum', PrimitiveVariants::for('empty-state')->variants),
                    ComponentProp::option('size', PrimitiveVariants::for('empty-state')),
                    new ComponentProp('recipe', 'enum', PrimitiveVariants::allowed('empty-state.recipe')),
                ],
                slots: ['default', 'actions']),
            new ComponentContract('x-ui.block', ComponentStatus::Stable, '2.3',
                props: [
                    new ComponentProp('spacing', 'enum', PrimitiveVariants::allowed('block.spacing'), 'md'), new ComponentProp('tone', 'enum', PrimitiveVariants::allowed('block.tone'), 'default'),
                ],
                slots: ['default']),
            new ComponentContract('x-ui.literal', ComponentStatus::Stable, '2.3',
                props: [new ComponentProp('as', 'enum', PrimitiveVariants::allowed('literal.as'), 'span'), self::bool('mono', false)],
                slots: ['default']),
            new ComponentContract('x-ui.summary-row', ComponentStatus::Stable, '2.3',
                props: [
                    self::string('label'), self::string('value'), new ComponentProp('as', 'enum', PrimitiveVariants::allowed('summary-row.as'), 'div'),
                    self::bool('definition', false), self::bool('emphasis', false), new ComponentProp('tone', 'enum', PrimitiveVariants::allowed('summary-row.tone'), 'default'), self::bool('numeric', true),
                ],
                slots: ['default']),
            new ComponentContract('x-ui.image', ComponentStatus::Stable, '2.3',
                props: [self::required('src'), self::required('alt'), new ComponentProp('width', 'int'), new ComponentProp('height', 'int'), self::bool('eager', false)]),
            new ComponentContract('x-ui.avatar', ComponentStatus::Stable, '1.0',
                props: [
                    self::string('name'), self::string('src'), ComponentProp::option('size', PrimitiveVariants::for('avatar')),
                    new ComponentProp('shape', 'enum', PrimitiveVariants::allowed('avatar.shape'), 'circle'), new ComponentProp('tone', 'int'), self::bool('decorative', false),
                ]),
            new ComponentContract('x-ui.avatar-group', ComponentStatus::Reserve, '1.0',
                props: [new ComponentProp('more', 'int', default: 0), ComponentProp::option('size', PrimitiveVariants::for('avatar-group'))],
                slots: ['default']),
            new ComponentContract('x-ui.byline', ComponentStatus::Stable, '1.0',
                props: [self::required('name'), self::string('href'), ComponentProp::option('size', PrimitiveVariants::for('byline'))],
                slots: ['default']),
            new ComponentContract('x-ui.kbd', ComponentStatus::Stable, '1.0',
                props: [new ComponentProp('keys', 'array', default: [])], slots: ['default']),
            new ComponentContract('x-ui.icon', ComponentStatus::Stable, '1.0',
                props: [
                    self::required('name'), self::enum('variant', PrimitiveVariants::for('icon')->variants), ComponentProp::option('size', PrimitiveVariants::for('icon')),
                    self::string('label'), self::bool('optional', false),
                ]),
            new ComponentContract('x-ui.icon-line', ComponentStatus::Stable, '2.0',
                props: [
                    self::required('icon'), ComponentProp::option('size', PrimitiveVariants::for('icon-line')),
                    new ComponentProp('tone', 'enum', PrimitiveVariants::allowed('icon-line.tone')),
                    new ComponentProp('as', 'enum', PrimitiveVariants::allowed('icon-line.as'), 'div'),
                ],
                slots: ['default']),
            new ComponentContract('x-ui.separator', ComponentStatus::Reserve, '1.0',
                props: [new ComponentProp('orientation', 'enum', PrimitiveVariants::allowed('separator.orientation'), 'horizontal'), self::bool('decorative', false)],
                slots: ['default']),
            new ComponentContract('x-ui.external-hint', ComponentStatus::Stable, '2.0',
                props: [self::bool('icon', false)]),
            new ComponentContract('x-ui.address', ComponentStatus::Stable, '2.0',
                props: [self::required('value'), new ComponentProp('as', 'enum', PrimitiveVariants::allowed('address.as'), 'address')]),
            new ComponentContract('x-ui.message-thread', ComponentStatus::Stable, '2.0',
                props: [self::string('label'), self::bool('live', false)], slots: ['default']),
            new ComponentContract('x-ui.message-thread.item', ComponentStatus::Stable, '2.0',
                props: [
                    self::required('author'), new ComponentProp('side', 'enum', PrimitiveVariants::allowed('message-thread.item.side'), 'own'),
                    self::string('time'), self::string('datetime'), self::string('body'), self::bool('redacted', false), self::string('redactedText'),
                ],
                slots: ['default', 'attachments']),
        ];
    }

    /** @param  list<string>  $allowed  İlki varsayılandır. */
    private static function enum(string $name, array $allowed): ComponentProp
    {
        return new ComponentProp($name, 'enum', $allowed, $allowed[0]);
    }
}
