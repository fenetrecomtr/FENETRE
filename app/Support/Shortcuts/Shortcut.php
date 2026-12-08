<?php

namespace App\Support\Shortcuts;

/**
 * Tek bir klavye kısayolunun tanımı.
 *
 * `keys` bir tuş dizisidir: tek elemanlı dizi tek vuruş ("mod+k", "/", "?"),
 * çok elemanlı dizi art arda basılan tuşlardır (["g", "d"]). "mod" macOS'ta
 * Cmd, diğer sistemlerde Ctrl demektir.
 */
final readonly class Shortcut
{
    /**
     * @param  list<string>  $keys  Tuş dizisi, küçük harfli (örn. ['g', 'd']).
     * @param  string  $labelKey  Çeviri anahtarı (lang/{dil}/shortcuts.php içindeki `actions.*`).
     */
    public function __construct(
        public string $id,
        public ShortcutCategory $category,
        public array $keys,
        public string $labelKey,
        public ShortcutAction $action,
        public ?string $target = null,
    ) {}

    public function label(): string
    {
        return __("shortcuts.actions.{$this->labelKey}");
    }

    /** Tuş dizisinin karşılaştırma için tek metin hali (örn. "g d"). */
    public function sequence(): string
    {
        return implode(' ', $this->keys);
    }

    /**
     * Yardım penceresinde gösterilecek tuş başlıkları: dizideki her adım için tuş jetonları.
     * "mod" jetonunu tarayıcı betiği platforma göre (Cmd/Ctrl) yeniden yazar.
     *
     * @return list<list<array{token: string, text: string}>>
     */
    public function keyCaps(): array
    {
        return array_map(
            fn (string $step): array => array_map(
                fn (string $token): array => ['token' => $token, 'text' => self::capText($token)],
                explode('+', $step),
            ),
            $this->keys,
        );
    }

    private static function capText(string $token): string
    {
        return match ($token) {
            'mod' => 'Ctrl',
            'alt' => 'Alt',
            'shift' => 'Shift',
            'escape' => 'Esc',
            default => mb_strtoupper($token),
        };
    }

    /**
     * Tarayıcı betiğine giden biçim.
     *
     * @return array{id: string, category: string, keys: list<string>, label: string, action: string, target: string|null}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category->value,
            'keys' => $this->keys,
            'label' => $this->label(),
            'action' => $this->action->value,
            'target' => $this->target,
        ];
    }
}
