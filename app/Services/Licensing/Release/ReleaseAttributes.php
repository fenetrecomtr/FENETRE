<?php

namespace App\Services\Licensing\Release;

use App\Models\LicenseRelease;

/**
 * Yayın hattının `license_releases` üzerine eklediği sütunların (kanal, değişiklik günlüğü, paket imzası)
 * tipli okuma/yazma noktası. Model sınıfı bu sütunları henüz bildirmediği için dönüşümler burada yapılır.
 */
final class ReleaseAttributes
{
    public static function channel(LicenseRelease $release): ReleaseChannel
    {
        return ReleaseChannel::tryFrom((string) $release->getAttribute('channel')) ?? ReleaseChannel::Stable;
    }

    /** @return array<string, string> Dil kodu => metin. */
    public static function changelog(LicenseRelease $release): array
    {
        $raw = $release->getAttribute('changelog');
        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);

        return is_array($decoded) ? array_filter($decoded, 'is_string') : [];
    }

    /** İstenen dildeki günlük; yoksa kaynak dil, o da yoksa herhangi biri; hiç yoksa null. */
    public static function changelogFor(LicenseRelease $release, string $locale): ?string
    {
        $entries = self::changelog($release);

        return $entries[$locale] ?? $entries[(string) config('locales.source')] ?? (array_values($entries)[0] ?? null);
    }

    public static function signature(LicenseRelease $release): ?string
    {
        $signature = $release->getAttribute('signature');

        return is_string($signature) && $signature !== '' ? $signature : null;
    }

    public static function signatureKid(LicenseRelease $release): ?string
    {
        $kid = $release->getAttribute('signature_kid');

        return is_string($kid) && $kid !== '' ? $kid : null;
    }

    /**
     * @param  array<string, string>  $changelog
     * @return array<string, mixed> Yazılacak ham sütun değerleri.
     */
    public static function columns(ReleaseChannel $channel, array $changelog): array
    {
        return [
            'channel' => $channel->value,
            'changelog' => $changelog === [] ? null : json_encode($changelog, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ];
    }
}
