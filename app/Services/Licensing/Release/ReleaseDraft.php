<?php

namespace App\Services\Licensing\Release;

/**
 * Yeni sürüm kaydının yönetici girdisi: kanal, doğrudan atlanabilecek en düşük sürüm ve notlar.
 */
final readonly class ReleaseDraft
{
    /**
     * @param  ?string  $minFromVersion  Bu sürümden DÜŞÜK kurulumlar pakete doğrudan atlayamaz (köprü sürümü sunulur).
     * @param  array<string, string>  $changelog  Dil kodu => değişiklik günlüğü metni.
     * @param  int  $rolloutPercent  Kademeli yayın (canary): sürüm lisansların yalnız bu yüzdesine (1-100) sunulur.
     */
    public function __construct(
        public ReleaseChannel $channel = ReleaseChannel::Stable,
        public ?string $minFromVersion = null,
        public ?string $releaseNotes = null,
        public array $changelog = [],
        public int $rolloutPercent = 100,
    ) {}
}
