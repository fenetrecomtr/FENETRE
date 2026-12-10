<?php

namespace App\Services\Licensing\Release;

use App\Models\LicenseRelease;

/**
 * Yayın hattının `license_releases` üzerine eklediği sütunların (kanal, değişiklik günlüğü, paket imzası)
 * tipli okuma/yazma noktası (kanal geçersizse kararlı, günlük yalnız metin değerli). JSON dönüşümü model cast'indedir.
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
        $entries = $release->getAttribute('changelog');

        return is_array($entries) ? array_filter($entries, 'is_string') : [];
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
            'changelog' => $changelog === [] ? null : $changelog,
        ];
    }
}
