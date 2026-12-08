<?php

namespace App\Services\Licensing\Release;

use App\Models\License;
use App\Models\LicenseRelease;
use App\Services\Licensing\LicenseOptions;
use App\Support\Ops\ConfiguredUrl;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Paket indirme için kısa ömürlü, imzalı ve KULLANIM SINIRLI bağlantı üretir. Bağlantı lisansa ve sürüme
 * bağlıdır; her bağlantıya benzersiz bir izin kimliği (`grant`) eklenir ve paket ucu bu kimlikle en çok
 * `MAX_USES` indirmeye izin verir (kesilen indirmenin yeniden denenebilmesi için tek değil, sınırlı).
 */
final class DownloadLinkIssuer
{
    /** Bir bağlantıyla yapılabilecek en çok indirme denemesi. */
    public const MAX_USES = 3;

    public const ROUTE = 'license.update.package';

    public function __construct(private readonly LicenseOptions $options) {}

    /** @return array{url: string, expires_at: Carbon} */
    public function issue(License $license, LicenseRelease $release): array
    {
        $expiresAt = now()->addMinutes($this->options->downloadLinkTtlMinutes());

        // ERP istemcisi "aynı kaynak, https" denetimi yapar: kök istekten değil yapılandırmadan gelir.
        $url = ConfiguredUrl::make(fn (): string => URL::temporarySignedRoute(self::ROUTE, $expiresAt, [
            'release' => $release->public_id,
            'license' => $license->public_id,
            'grant' => (string) Str::ulid(),
        ]));

        return ['url' => $url, 'expires_at' => $expiresAt];
    }
}
