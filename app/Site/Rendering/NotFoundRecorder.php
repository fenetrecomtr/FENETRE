<?php

namespace App\Site\Rendering;

use App\Models\Cms\NotFoundHit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Bulunamayan yolları yönlendirme önerisi için sayar. Yalnız insan gibi görünen sayfa isteklerini (belge
 * isteği + tarayıcı) sayar; bot gürültüsü ve kaynak dosya istekleri sayılmaz, yazma saniye başına sınırlıdır.
 */
final class NotFoundRecorder
{
    /** Saniyede en çok yazılacak 404 kaydı. */
    private const PER_SECOND = 20;

    private const BOT_PATTERN = '/bot|crawl|spider|slurp|curl|wget|python|scan|monitor|headless/i';

    public function record(Request $request, ?string $locale, string $path): void
    {
        if (! $request->isMethod('GET') || ! $this->looksLikeVisitor($request)) {
            return;
        }

        if (! RateLimiter::attempt('site:404-record', self::PER_SECOND, fn (): bool => true, 1)) {
            return;
        }

        if ($this->tableFull()) {
            return;
        }

        try {
            NotFoundHit::record($locale, $path === '' ? '/' : '/'.$path, $request->headers->get('referer'));
        } catch (Throwable $exception) {
            // Sayaç yardımcı bir özelliktir; kaydedilemese de sayfa yanıtı bozulmaz.
            report($exception);
        }
    }

    /** Sayaç tablosu üst sınıra ulaştı mı? Sayım dakikada bir yenilenir (her istekte `count` yok). */
    private function tableFull(): bool
    {
        $rows = Cache::remember('site:404-rows', 60, fn (): int => NotFoundHit::query()->count());

        return $rows >= (int) config('site.not_found.max_rows');
    }

    private function looksLikeVisitor(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        if ($agent === '' || preg_match(self::BOT_PATTERN, $agent) === 1) {
            return false;
        }

        $destination = $request->headers->get('Sec-Fetch-Dest');

        return $destination === null ? str_contains($agent, 'Mozilla') : $destination === 'document';
    }
}
