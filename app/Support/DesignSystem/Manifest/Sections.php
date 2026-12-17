<?php

namespace App\Support\DesignSystem\Manifest;

use App\Support\DesignSystem\ComponentContract;
use App\Support\DesignSystem\ComponentProp;
use App\Support\DesignSystem\ComponentStatus;
use App\Support\DesignSystem\DeclaresProps;
use App\Support\DesignSystem\ProvidesComponentContracts;
use App\Support\DesignSystem\SectionHeading;
use App\Support\DesignSystem\SectionVariants;

/**
 * Section bileşenlerinin sözleşmeleri. Her section adlı bir <section>'dır (aria-labelledby) ve dikey boşluğunu `layout.css`
 * ritminden alır.
 */
final class Sections implements ProvidesComponentContracts
{
    use DeclaresProps;

    public static function contracts(): array
    {
        return [
            self::stable('blog-feed',
                [self::string('eyebrow'), self::required('title'), self::array('featured', null), self::array('posts'), self::string('description'), self::array('link', null), ...self::heading()]),
            self::stable('case-study-strip',
                [self::string('eyebrow'), self::required('title'), self::array('cases'), self::string('description'), self::array('link', null), ...self::heading()]),
            self::stable('cta-band',
                [
                    self::required('title'), self::string('description'), self::array('actions'), self::array('form', null), self::string('note'),
                    self::option('variant', 'cta-band.variant'), self::option('tone', 'cta-band.tone'), ...self::heading(),
                ],
                ['default']),
            self::stable('faq-split',
                [
                    self::required('title'), self::array('items'), self::string('description'), self::array('actions'), self::array('help', null), self::bool('group', false),
                    self::bool('html', false), self::bool('framed', true), ...self::heading(),
                ],
                ['help']),
            self::stable('feature-bento',
                [self::string('eyebrow'), self::required('title'), self::string('description'), self::array('items'), ...self::heading()],
                ['actions']),
            self::stable('feature-split',
                [
                    self::required('title'), self::string('description'), self::array('bullets'), self::array('image', null),
                    self::option('position', 'feature-split.position'), self::array('actions'), ...self::heading(),
                ]),
            self::stable('hero-manifesto',
                [
                    self::string('eyebrow'), self::required('title'), self::string('description'), self::array('clauses'), self::array('meta'),
                    ...self::heading('hero-manifesto'),
                ],
                ['actions']),
            self::stable('hero-product',
                [
                    self::required('title'), self::string('eyebrow'), self::string('description'), self::array('actions'), self::array('notes'),
                    self::array('image', null), self::string('caption'), ...self::heading('hero-product'),
                ],
                ['media']),
            self::stable('hero-system',
                [
                    self::required('title'), self::string('eyebrow'), self::string('description'), self::array('actions'), self::string('core'),
                    self::array('nodes'), self::array('labels'), self::string('mapLabel'), self::string('caption'), self::string('wordmark'), ...self::heading('hero-system'),
                ]),
            self::stable('intro', [self::required('title'), self::string('eyebrow'), self::string('description'), ...self::heading()]),
            self::stable('logo-wall-marquee',
                [
                    self::required('title'), self::array('items'), new ComponentProp('rows', 'int', default: 1), self::option('speed', 'logo-wall-marquee.speed'),
                    self::bool('static', false), self::bool('grid', false), ...self::heading(),
                ],
                keyboard: ['Tab' => 'focus-pause', 'Enter / Space' => 'toggle-marquee']),
            self::reserve('changelog',
                [self::string('eyebrow'), self::required('title'), self::string('description'), self::array('releases'), self::array('link', null), ...self::heading()]),
            self::stable('metrics-ledger',
                [
                    self::string('eyebrow'), self::required('title'), self::string('description'), self::string('caption'), self::array('headers'), self::array('rows'),
                    self::array('total', null), ...self::heading(),
                ]),
            self::stable('pricing-compare',
                [self::string('eyebrow'), self::required('title'), self::array('plans'), self::array('groups'), self::string('description'), self::string('note'), ...self::heading()],
                keyboard: ['Tab' => 'focus-pricing']),
            self::reserve('pull-quote',
                [
                    self::required('title'), self::string('quote'), self::string('author'), self::string('role'), self::string('company'), self::string('avatar'),
                    self::array('metric', null), ...self::heading(),
                ]),
            self::stable('process-rail',
                [self::string('eyebrow'), self::required('title'), self::string('description'), self::array('steps'), ...self::heading()],
                ['actions']),
            self::stable('screenshot-gallery',
                [self::string('eyebrow'), self::required('title'), self::array('items'), ...self::heading()], keyboard: ['Tab' => 'focus-strip', 'ArrowLeft / ArrowRight' => 'scroll-strip']),
            self::stable('services-index',
                [self::string('eyebrow'), self::required('title'), self::bool('titleHidden', false), self::string('description'), self::array('items'), ...self::heading()]),
            self::reserve('stats-band',
                [self::string('eyebrow'), self::required('title'), self::string('description'), self::array('items'), ...self::heading()]),
            self::stable('team-roster',
                [self::string('eyebrow'), self::required('title'), self::array('members'), self::string('description'), ...self::heading()]),
            self::stable('testimonial-stack',
                [self::string('eyebrow'), self::required('title'), self::string('description'), self::array('items'), ...self::heading()]),
            new ComponentContract('x-ui.section.shared.b-actions', ComponentStatus::Stable, '2.0', [self::array('actions')]),
        ];
    }

    /**
     * @param  list<ComponentProp>  $props
     * @param  list<string>  $slots
     * @param  array<string, string>  $keyboard
     */
    private static function stable(string $section, array $props, array $slots = [], array $keyboard = []): ComponentContract
    {
        return new ComponentContract('x-ui.section.'.$section, ComponentStatus::Stable, '2.0', $props, $slots, keyboard: $keyboard);
    }

    /**
     * Henüz bir sayfanın kullanmadığı ama sözleşmesi kararlı section (envanterde bilinçli tutulur).
     *
     * @param  list<ComponentProp>  $props
     * @param  list<string>  $slots
     */
    private static function reserve(string $section, array $props, array $slots = []): ComponentContract
    {
        return new ComponentContract('x-ui.section.'.$section, ComponentStatus::Reserve, '2.4', $props, $slots);
    }

    /**
     * Başlık etiketi ve kök kimliği (her section'da ortak). Giriş hero'ları H1 üretebilir.
     *
     * @return list<ComponentProp>
     */
    private static function heading(?string $hero = null): array
    {
        $tag = $hero === null
            ? new ComponentProp('headingTag', 'enum', SectionHeading::TAGS, SectionHeading::TAGS[0])
            : self::option('headingTag', $hero.'.headingTag');

        return [$tag, self::string('id')];
    }

    private static function option(string $name, string $axis): ComponentProp
    {
        $allowed = SectionVariants::allowed($axis);

        return new ComponentProp($name, 'enum', $allowed, $allowed[0]);
    }
}
