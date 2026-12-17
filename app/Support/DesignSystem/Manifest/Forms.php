<?php

namespace App\Support\DesignSystem\Manifest;

use App\Support\DesignSystem\ComponentContract;
use App\Support\DesignSystem\ComponentProp;
use App\Support\DesignSystem\ComponentStatus;
use App\Support\DesignSystem\DeclaresProps;
use App\Support\DesignSystem\PrimitiveVariants;
use App\Support\DesignSystem\ProvidesComponentContracts;

/**
 * Form bileşenlerinin sözleşmeleri (alanlar, parola girdisi ve hesap ekranı düzeni, seçim denetimleri, hata özeti, bot koruması, dosya yükleme, sayaç, puanlama).
 * Alan içindeki denetim yardım/hata bağını `FieldAria` ile devralır.
 */
final class Forms implements ProvidesComponentContracts
{
    use DeclaresProps;

    private const CHOICE_KEYS = ['Space' => 'toggle-choice'];

    public static function contracts(): array
    {
        return [
            new ComponentContract('x-ui.form', ComponentStatus::Stable, '2.3',
                props: [
                    self::string('action'), new ComponentProp('method', 'enum', PrimitiveVariants::allowed('form.method'), 'post'),
                    new ComponentProp('layout', 'enum', PrimitiveVariants::allowed('form.layout'), 'stack'), self::bool('lock', false), self::bool('csrf', true),
                ],
                slots: ['default']),
            new ComponentContract('x-ui.field', ComponentStatus::Stable, '1.0',
                props: [
                    self::string('for'), self::string('label'), self::string('help'), self::string('error'), self::bool('required', false), self::bool('optional', false),
                    new ComponentProp('orientation', 'enum', PrimitiveVariants::allowed('field.orientation'), 'vertical'), self::bool('fieldset', false),
                    new ComponentProp('helpPlacement', 'enum', PrimitiveVariants::allowed('field.help-placement'), 'after'), self::bool('labelHidden', false),
                ],
                slots: ['default', 'labelAction']),
            new ComponentContract('x-ui.label', ComponentStatus::Stable, '1.0',
                props: [
                    self::string('for'), self::bool('required', false), self::bool('optional', false), self::bool('visuallyHidden', false),
                    new ComponentProp('as', 'enum', PrimitiveVariants::allowed('label.as'), 'label'),
                ],
                slots: ['default']),
            new ComponentContract('x-ui.field-error', ComponentStatus::Stable, '2.0',
                props: [self::string('id')], slots: ['default']),
            new ComponentContract('x-ui.form-note', ComponentStatus::Reserve, '2.4', slots: ['default']),
            new ComponentContract('x-ui.input', ComponentStatus::Stable, '1.0',
                props: [self::string('type', 'text'), ComponentProp::option('size', PrimitiveVariants::for('input')), self::bool('invalid', false)]),
            new ComponentContract('x-ui.textarea', ComponentStatus::Stable, '1.0',
                props: [self::bool('invalid', false), self::bool('autosize', false)], slots: ['default']),
            new ComponentContract('x-ui.select', ComponentStatus::Stable, '1.0',
                props: [ComponentProp::option('size', PrimitiveVariants::for('select')), self::bool('invalid', false), self::string('placeholder')],
                slots: ['default']),
            new ComponentContract('x-ui.input-group', ComponentStatus::Stable, '1.0',
                props: [ComponentProp::option('size', PrimitiveVariants::for('input-group')), ComponentProp::option('variant', PrimitiveVariants::for('input-group'))],
                slots: ['default', 'prefix', 'suffix']),
            new ComponentContract('x-ui.number-stepper', ComponentStatus::Reserve, '2.4',
                props: [self::required('id'), ComponentProp::option('size', PrimitiveVariants::for('number-stepper')), self::bool('invalid', false)],
                keyboard: ['Enter / Space' => 'activate-button']),
            new ComponentContract('x-ui.segmented', ComponentStatus::Reserve, '2.4',
                props: [
                    self::required('name'), self::required('label'), new ComponentProp('options', 'array', default: []), self::string('value'),
                    ComponentProp::option('size', PrimitiveVariants::for('segmented')),
                ],
                keyboard: ['{arrows}' => 'arrows-radio']),
            new ComponentContract('x-ui.password-input', ComponentStatus::Stable, '1.0',
                props: [self::required('id')],
                keyboard: ['Enter / Space' => 'toggle-password']),
            new ComponentContract('x-ui.auth-layout', ComponentStatus::Stable, '1.0',
                props: [new ComponentProp('brand', 'array', required: true), new ComponentProp('languages', 'array', default: []), new ComponentProp('legal', 'array', default: [])],
                slots: ['default', 'visual']),
            new ComponentContract('x-ui.auth-visual', ComponentStatus::Stable, '1.0',
                props: [self::required('name'), self::required('title'), self::string('text'), new ComponentProp('modules', 'array', default: [])]),
            new ComponentContract('x-ui.checkbox', ComponentStatus::Stable, '1.0',
                props: [self::string('label'), self::string('description'), self::bool('invalid', false), self::bool('indeterminate', false)],
                slots: ['default'], keyboard: self::CHOICE_KEYS),
            new ComponentContract('x-ui.radio', ComponentStatus::Stable, '1.0',
                props: [self::string('label'), self::string('description'), self::bool('invalid', false)],
                slots: ['default'], keyboard: ['{arrows}' => 'arrows-radio', 'Space' => 'select-radio']),
            new ComponentContract('x-ui.switch', ComponentStatus::Reserve, '1.0',
                props: [self::string('label'), self::string('description'), self::bool('invalid', false)],
                slots: ['default'], keyboard: self::CHOICE_KEYS),
            new ComponentContract('x-ui.choice', ComponentStatus::Stable, '2.0',
                props: [
                    self::string('type', 'checkbox'), self::string('control', 'ui-checkbox'), self::string('role'), self::string('label'),
                    self::string('description'), self::bool('invalid', false), self::bool('indeterminate', false),
                ],
                slots: ['default']),
            new ComponentContract('x-ui.choice-group', ComponentStatus::Stable, '1.0',
                props: [new ComponentProp('layout', 'enum', PrimitiveVariants::allowed('choice-group.layout'), 'stack')],
                slots: ['default']),
            new ComponentContract('x-ui.consent', ComponentStatus::Stable, '1.0',
                props: [self::string('name'), self::string('id'), self::bool('checked', false), self::string('error'), self::string('errorId'), self::bool('required', true)],
                slots: ['default'], keyboard: self::CHOICE_KEYS),
            new ComponentContract('x-ui.honeypot', ComponentStatus::Stable, '1.0',
                props: [self::string('name'), self::required('label')]),
            new ComponentContract('x-ui.captcha', ComponentStatus::Stable, '2.0',
                props: [
                    self::required('siteKey'), self::required('scriptUrl'), self::string('noscript'),
                    new ComponentProp('mode', 'enum', PrimitiveVariants::allowed('captcha.mode'), 'auto'),
                ],
                events: ['support-turnstile-reset (explicit)' => 'listens']),
            new ComponentContract('x-ui.error-summary', ComponentStatus::Stable, '2.0',
                props: [
                    new ComponentProp('errors', 'object'), new ComponentProp('fields', 'array', default: []), new ComponentProp('entries', 'array'),
                    self::string('title'), new ComponentProp('attempt', 'int'),
                ],
                keyboard: ['Enter' => 'jump-field']),
            new ComponentContract('x-ui.file-upload', ComponentStatus::Stable, '2.0',
                props: [self::required('id')], slots: ['default'],
                events: ['livewire-upload-start, -progress, -finish, -error, -cancel' => 'listens'],
                keyboard: ['Enter / Space' => 'open-picker']),
            new ComponentContract('x-ui.attachment', ComponentStatus::Stable, '2.0',
                props: [
                    self::required('name'), self::string('size'), new ComponentProp('status', 'enum', PrimitiveVariants::for('attachment')->variants, 'ready'),
                    self::string('message'), self::string('href'), self::bool('removable', false), self::string('removeLabel'), new ComponentProp('progress', 'int'),
                ]),
            new ComponentContract('x-ui.character-count', ComponentStatus::Stable, '2.0',
                props: [self::required('id'), new ComponentProp('max', 'int', required: true)], slots: ['default']),
            new ComponentContract('x-ui.rating', ComponentStatus::Stable, '2.0',
                props: [
                    self::required('id'), self::required('name'), self::required('label'), new ComponentProp('max', 'int', default: 5),
                    new ComponentProp('value', 'int'), self::string('low'), self::string('high'), self::string('error'), self::bool('required', false),
                ],
                keyboard: ['{arrows}' => 'arrows-rating']),
        ];
    }
}
