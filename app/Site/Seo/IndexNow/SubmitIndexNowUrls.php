<?php

namespace App\Site\Seo\IndexNow;

use App\Settings\SeoSettings;
use App\Support\Seo\SiteIdentity;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Biriken adresleri IndexNow uç noktasına toplu gönderir (`POST`, JSON). Hata, sayfa yayınını etkilemez:
 * günlüğe yazılır ve iş birkaç kez yeniden denenir. Anahtar dosyası adresi site kökündeki `/{anahtar}.txt`'dir.
 */
final class SubmitIndexNowUrls implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function handle(IndexNowNotifier $notifier, SeoSettings $settings, SiteIdentity $site): void
    {
        $pending = $notifier->drain();
        $key = (string) $settings->indexnow_key;

        if ($pending === [] || ! $settings->indexnow_enabled || $key === '') {
            return;
        }

        $chunks = array_chunk($pending, max(1, (int) config('seo.indexnow.batch_limit')), preserve_keys: true);

        foreach ($chunks as $index => $chunk) {
            // Bu parça ve henüz işlenmemiş sonraki parçalar: hata halinde hepsi kuyruğa geri konur.
            $remaining = array_merge(...array_slice($chunks, $index));

            try {
                $response = Http::asJson()->timeout(10)->post((string) config('seo.indexnow.endpoint'), [
                    'host' => parse_url($site->baseUrl(), PHP_URL_HOST),
                    'key' => $key,
                    'keyLocation' => $site->url($key.'.txt'),
                    'urlList' => array_keys($chunk),
                ]);
            } catch (Throwable $exception) {
                $notifier->requeue($remaining);

                throw $exception;
            }

            // 200/202: kabul edildi. Diğer yanıtlar: adresler kuyruğa geri konur ve iş yeniden denenir.
            if (! in_array($response->status(), [200, 202], true)) {
                $notifier->requeue($remaining);
                $this->release((int) ($this->backoff[$this->attempts() - 1] ?? 300));

                return;
            }

            $notifier->markPinged($chunk);
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::warning('IndexNow bildirimi gönderilemedi.', ['error' => $exception->getMessage()]);
    }
}
