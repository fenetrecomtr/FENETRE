<?php

namespace App\Site\Rendering\Sections\Content\Support;

use Illuminate\Support\Str;

/**
 * Tek bir sayfa isteğinin başlık dökümü: sayfada kullanılan kimlikler (çakışmasız), içindekiler maddeleri
 * ve "gömülü" kip. Gömülü kipte (yasal sayfa gibi sayfa düzeyinde içindekiler taşıyan şablonlar) metin blokları
 * kendi kabını ve satır içi içindekilerini basmaz; yalnızca başlıkları kaydeder.
 */
final class OutlineScope
{
    /** Sayfa iskeletinin kendi kullandığı kimlikler: başlıklar bunlarla çakışmaz. */
    private const RESERVED = ['main'];

    private bool $embedded = false;

    /** @var array<string, true> */
    private array $used = [];

    /** @var list<array{id: string, label: string, level: int}> */
    private array $items = [];

    public function __construct(private readonly string $locale)
    {
        $this->used = array_fill_keys(self::RESERVED, true);
    }

    /** Sayfa düzeyinde içindekiler kurulacak: metin blokları kabını ve kendi içindekilerini basmaz. */
    public function embed(): void
    {
        $this->embedded = true;
    }

    public function isEmbedded(): bool
    {
        return $this->embedded;
    }

    /** Metinden, bu sayfada daha önce verilmemiş bir bağ kimliği üretir (`bolum`, `bolum-2`, ...). */
    public function claim(string $text): string
    {
        $base = Str::slug($text, '-', $this->locale);
        $base = $base === '' ? 'section' : $base;
        $id = $base;

        for ($suffix = 2; isset($this->used[$id]); $suffix++) {
            $id = $base.'-'.$suffix;
        }

        $this->used[$id] = true;

        return $id;
    }

    /** İçindekiler maddesi ekler (yalnız 2. ve 3. düzey başlıklar). */
    public function register(string $id, string $label, int $level): void
    {
        if ($level === 2 || $level === 3) {
            $this->items[] = ['id' => $id, 'label' => $label, 'level' => $level];
        }
    }

    /** @return list<array{id: string, label: string, level: int}> */
    public function items(): array
    {
        return $this->items;
    }
}
