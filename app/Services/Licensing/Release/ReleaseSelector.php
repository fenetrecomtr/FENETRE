<?php

namespace App\Services\Licensing\Release;

use App\Enums\Licensing\ReleaseStatus;
use App\Models\License;
use App\Models\LicenseRelease;

/**
 * Bir lisansa, istemcisinin sürümüne göre sunulacak güncellemeyi seçer.
 *
 * Aday: yayında, paketi olan, istemci sürümünden DAHA YENİ, lisansın kanalında görünen ve istemcinin
 * atlayabileceği (`min_from_version`) sürümler. Adaylar arasında en yüksek sürüm döner; istemci en yeniye
 * doğrudan atlayamıyorsa atlayabileceği en yüksek "köprü" sürümü alır, sonraki denetimde bir sonrakini görür.
 */
final class ReleaseSelector
{
    /** Lisansın kanalı: `update_channel` sütunu; bilinmeyen değer kararlı kanala düşer. */
    public function channelOf(License $license): ReleaseChannel
    {
        return ReleaseChannel::tryFrom((string) $license->getAttribute('update_channel')) ?? ReleaseChannel::Stable;
    }

    public function for(License $license, string $clientVersion): ?LicenseRelease
    {
        if (! ReleaseVersion::isValid($clientVersion)) {
            return null;
        }

        $channels = array_map(fn (ReleaseChannel $channel): string => $channel->value, $this->channelOf($license)->visibleChannels());

        return LicenseRelease::query()
            ->where('status', ReleaseStatus::Published)
            ->whereIn('channel', $channels)
            ->whereNotNull('package_path')
            ->whereNotNull('sha256')
            ->get()
            ->filter(fn (LicenseRelease $release): bool => self::inRollout($release, $license))
            ->filter(fn (LicenseRelease $release): bool => version_compare($release->version, $clientVersion, '>')
                && ($release->min_from_version === null || version_compare($clientVersion, $release->min_from_version, '>=')))
            ->sort(fn (LicenseRelease $a, LicenseRelease $b): int => version_compare($b->version, $a->version))
            ->first();
    }

    /**
     * Kademeli yayın: lisans, sürümün yüzdesine kararlı bir kovayla (lisans + sürüm) girer; aynı lisans aynı
     * sürüm için her zaman aynı cevabı alır, yüzde artırılınca yeni lisanslar eklenir, çıkan olmaz.
     */
    public static function inRollout(LicenseRelease $release, License $license): bool
    {
        $percent = (int) ($release->getAttribute('rollout_percent') ?? 100);

        return $percent >= 100 || (crc32($license->public_id.'|'.$release->version) % 100) < $percent;
    }
}
