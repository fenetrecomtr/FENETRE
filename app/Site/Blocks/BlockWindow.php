<?php

namespace App\Site\Blocks;

use App\Site\Rendering\SiteContext;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Singleton;
use Throwable;

/**
 * Blokların görünürlük penceresinin (`visible_from` / `visible_until`) TEK süzgeci. Sayfa HTML'i, Markdown ikizi, arama
 * dizini, besleme, yapısal veri ve giriş bloğu kararları aynı süzgeçten geçer; pencere dışı blok hiçbir çıktıya sızmaz.
 * Önizleme her şeyi görür. Uçlar dahildir ve saniye hassasiyetiyle karşılaştırılır.
 *
 * Süzgeç ayrıca baktığı blokların bir sonraki ve en son pencere değişim anını biriktirir: önbellek ara katmanı süreleri
 * sonraki ana sınırlar, `Last-Modified` en son andan eski kalmaz. Birikim istek başında `reset()` ile sıfırlanır.
 */
#[Singleton]
final class BlockWindow
{
    private ?int $next = null;

    private ?int $last = null;

    /**
     * Şu anda görünen bloklar (sıra korunur, anahtarlar yeniden numaralanır).
     *
     * @param  array<int|string, mixed>  $blocks
     * @return list<array<string, mixed>>
     */
    public function visible(array $blocks): array
    {
        $now = CarbonImmutable::now()->getTimestamp();
        $visible = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            [$from, $until] = $this->bounds((array) ($block['data'] ?? []));
            $this->observe($now, $from, $until === null ? null : $until + 1);

            if (($from === null || $now >= $from) && ($until === null || $now <= $until)) {
                $visible[] = $block;
            }
        }

        return $visible;
    }

    /**
     * Bağlamda çizilecek bloklar: önizlemede tümü, aksi halde yalnız görünenler.
     *
     * @param  array<int|string, mixed>  $blocks
     * @return list<array<string, mixed>>
     */
    public function forContext(array $blocks, SiteContext $context): array
    {
        return $context->preview ? array_values(array_filter($blocks, 'is_array')) : $this->visible($blocks);
    }

    /**
     * Blokların görünürlüğünün değiştiği tüm anlar (Unix saniyesi): açılış anı ve kapanıştan sonraki ilk saniye.
     *
     * @param  array<int|string, mixed>  $blocks
     * @return list<int>
     */
    public function transitions(array $blocks): array
    {
        $moments = [];

        foreach ($blocks as $block) {
            [$from, $until] = $this->bounds(is_array($block) ? (array) ($block['data'] ?? []) : []);

            foreach ([$from, $until === null ? null : $until + 1] as $moment) {
                if ($moment !== null) {
                    $moments[] = $moment;
                }
            }
        }

        return $moments;
    }

    /** Son `reset()` çağrısından beri bakılan bloklarda gelecekteki ilk değişim anı. */
    public function nextChange(): ?CarbonImmutable
    {
        return $this->next === null ? null : CarbonImmutable::createFromTimestamp($this->next, config('app.timezone'));
    }

    /** Son `reset()` çağrısından beri bakılan bloklarda gerçekleşmiş en son değişim anı. */
    public function lastChange(): ?CarbonImmutable
    {
        return $this->last === null ? null : CarbonImmutable::createFromTimestamp($this->last, config('app.timezone'));
    }

    public function reset(): void
    {
        $this->next = null;
        $this->last = null;
    }

    private function observe(int $now, ?int ...$moments): void
    {
        foreach ($moments as $moment) {
            if ($moment === null) {
                continue;
            }

            if ($moment > $now) {
                $this->next = $this->next === null ? $moment : min($this->next, $moment);
            } else {
                $this->last = $this->last === null ? $moment : max($this->last, $moment);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: ?int, 1: ?int} Başlangıç ve bitiş anı (Unix saniyesi); boş ya da okunamayan değer sınır koymaz.
     */
    private function bounds(array $data): array
    {
        return [$this->timestamp($data['visible_from'] ?? null), $this->timestamp($data['visible_until'] ?? null)];
    }

    private function timestamp(mixed $value): ?int
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->getTimestamp();
        } catch (Throwable) {
            return null;
        }
    }
}
