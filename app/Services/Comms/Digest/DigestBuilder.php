<?php

namespace App\Services\Comms\Digest;

use App\Enums\Comms\NotificationSeverity;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Bir kullanıcının panel bildirim kutusundaki düşük ciddiyetli (`info`) kayıtlardan özet içeriğini kurar.
 * E-postaya yalnız başlık ve kısa gövde girer; bağlantı, adres ya da gizli veri taşınmaz.
 */
class DigestBuilder
{
    /** Özet e-postasında en fazla bu kadar madde listelenir (kalanı sayıyla belirtilir). */
    private const MAX_ITEMS = 50;

    /**
     * @return array{count: int, items: string}|null Özetlenecek kayıt yoksa null
     */
    public function build(User $user, CarbonInterface $since): ?array
    {
        $lines = [];

        foreach ($user->notifications()->where('created_at', '>=', $since)->oldest()->get() as $notification) {
            $data = (array) $notification->data;

            if (($data['viewData']['severity'] ?? null) !== NotificationSeverity::Info->value) {
                continue;
            }

            $lines[] = '- '.trim((string) ($data['title'] ?? '')).($this->body($data) !== '' ? ': '.$this->body($data) : '');
        }

        if ($lines === []) {
            return null;
        }

        $total = count($lines);
        $shown = array_slice($lines, 0, self::MAX_ITEMS);

        if ($total > self::MAX_ITEMS) {
            $shown[] = __('comms_channels.commands.digest_more', ['count' => $total - self::MAX_ITEMS]);
        }

        return ['count' => $total, 'items' => implode("\n", $shown)];
    }

    /** @param  array<string, mixed>  $data */
    private function body(array $data): string
    {
        return trim(preg_replace('/\s+/', ' ', strip_tags((string) ($data['body'] ?? ''))) ?? '');
    }
}
