<?php

namespace App\Support\DesignSystem;

use LogicException;

/**
 * E-posta düzeninin (`comms.mail.layout`) görsel değerleri. E-posta istemcileri CSS değişkeni okumaz ve satır içi stil yazmak
 * zorunludur; bu yüzden her değer derleme anında tasarım sistemi token'ından okunur ve HTML'e sabit olarak basılır.
 * Düzen dosyasına ham renk, ölçü ya da yazı tipi yazılmaz: token değişince e-posta da değişir, ayrışma olmaz.
 */
final class MailPalette
{
    /** Satır aralığı çarpanı (e-posta istemcilerinde birimsiz satır yüksekliği güvenlidir; `--leading-*` token'ı yoktur). */
    private const LEADING = '1.45';

    /** @param  array<string, string>  $values */
    private function __construct(private readonly array $values) {}

    public static function fromTokens(TokenCatalog $tokens): self
    {
        $px = fn (string $name): string => TokenCatalog::pixels($tokens->value($name));

        return new self([
            'page' => $tokens->color('color-muted'),
            'card' => $tokens->color('color-background'),
            'line' => $tokens->color('color-border'),
            'text' => $tokens->color('color-foreground'),
            'subdued' => $tokens->color('color-muted-foreground'),
            'accent' => $tokens->color('color-primary'),
            'on-accent' => $tokens->color('color-primary-foreground'),
            'line-width' => $px('border-width'),
            'card-width' => $px('container-reading'),
            'radius-card' => $px('radius-lg'),
            'radius-button' => $px('radius-md'),
            // Çift tırnaklı aile adları satır içi `style="..."` içinde tek tırnağa çevrilir.
            'font' => str_replace('"', "'", (string) $tokens->value('font-sans')),
            'size-body' => $px('text-base'),
            'size-brand' => $px('text-lg'),
            'size-small' => $px('text-sm'),
            'size-caption' => $px('text-xs'),
            'weight-strong' => (string) $tokens->value('font-weight-semibold'),
            'unit' => $px('spacing'),
            'leading' => self::LEADING,
        ]);
    }

    /** Token değeri (`accent`, `line`, `size-body` ...). */
    public function get(string $name): string
    {
        return $this->values[$name] ?? throw new LogicException("Unknown mail palette value \"{$name}\".");
    }

    /** `--spacing` biriminin katı piksel olarak (`space(8)` => `32px`). */
    public function space(float|int $multiplier): string
    {
        return rtrim(rtrim(number_format((float) $this->get('unit') * $multiplier, 2, '.', ''), '0'), '.').'px';
    }
}
