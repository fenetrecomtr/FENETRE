<?php

namespace App\Services\Support;

use App\Enums\Support\BlockedSenderType;
use App\Models\Support\BlockedSender;
use Illuminate\Support\Str;

/**
 * Talep açılırken kötüye kullanım denetimi: engel listesi ve sezgisel spam puanı (0-100).
 * Honeypot, zaman tuzağı ve Turnstile giriş katmanında (form/denetleyici) uygulanır; bu sınıf yalnız
 * içerik ve gönderici kararını verir. Spam talebi silinmez: `is_spam` işaretiyle açılır.
 */
class SpamGuard
{
    /** Gönderici (e-posta, alan adı veya IP) engel listesinde mi? */
    public function isBlocked(string $email, ?string $ip = null): bool
    {
        $email = mb_strtolower(trim($email));
        $domain = str_contains($email, '@') ? Str::afterLast($email, '@') : '';

        return BlockedSender::query()->effective()->where(function ($query) use ($email, $domain, $ip): void {
            $query->where(fn ($q) => $q->where('type', BlockedSenderType::Email->value)->where('value', $email));

            if ($domain !== '') {
                // Alan adı engeli alt alan adlarını da kapsar (`example.com` engeli `mail.example.com`'u da engeller).
                $query->orWhere(fn ($q) => $q->where('type', BlockedSenderType::Domain->value)->whereIn('value', $this->domainChain($domain)));
            }

            if ($ip !== null) {
                $query->orWhere(fn ($q) => $q->where('type', BlockedSenderType::Ip->value)->where('value', $ip));
            }
        })->exists();
    }

    /**
     * `a.b.example.com` -> [`a.b.example.com`, `b.example.com`, `example.com`]; en az iki etiketli üst alan adları.
     *
     * @return list<string>
     */
    private function domainChain(string $domain): array
    {
        $labels = explode('.', $domain);
        $chain = [];

        while (count($labels) >= 2) {
            $chain[] = implode('.', $labels);
            array_shift($labels);
        }

        return $chain;
    }

    /** İçerik için spam puanı (0-100). */
    public function score(string $subject, string $body): int
    {
        $text = mb_strtolower($subject.' '.$body);
        $score = 0;

        $links = preg_match_all('~https?://\S+|www\.\S+~i', $body);

        if ($links > 3) {
            $score += min(40, 20 + ($links - 4) * 5);
        } elseif ($links > 0 && mb_strlen(trim($body)) < 40) {
            // Neredeyse yalnız bağlantıdan oluşan ileti.
            $score += 25;
        }

        $keywordHits = 0;

        foreach ((array) config('support.spam_keywords', []) as $keyword) {
            if ($keyword !== '' && str_contains($text, mb_strtolower($keyword))) {
                $keywordHits++;
            }
        }

        $score += min(60, $keywordHits * 30);

        $letters = preg_replace('/[^\p{L}]/u', '', $body) ?? '';

        if (mb_strlen($letters) > 20 && mb_strtoupper($letters) === $letters) {
            $score += 15;
        }

        if (mb_strtolower(trim($subject)) === mb_strtolower(trim($body)) && trim($body) !== '') {
            $score += 10;
        }

        return min(100, $score);
    }

    public function threshold(): int
    {
        return (int) config('support.lifecycle.spam_score_threshold', 60);
    }

    public function isSpam(int $score): bool
    {
        return $score >= $this->threshold();
    }
}
