<?php

namespace App\Site\Rendering;

/** `SiteLinks` çıktısı: güvenli, kanonik biçimli bağlantı ve dış bağlantı öznitelikleri. */
final readonly class ResolvedLink
{
    public function __construct(
        public string $href,
        public bool $external,
        public bool $newTab,
    ) {}

    /**
     * `<a>` için ek öznitelikler: dış bağlantıda ya da yeni sekmede `rel="noopener noreferrer"` ve `target`.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        if (! $this->external && ! $this->newTab) {
            return [];
        }

        return array_filter([
            'target' => $this->newTab ? '_blank' : null,
            'rel' => 'noopener noreferrer',
        ]);
    }
}
