<?php

namespace App\Support\Dashboard\Realtime;

use App\Broadcasting\PanelChannelAuthorizer;
use App\Models\User;
use Illuminate\Support\HtmlString;

/**
 * Tarayıcıdaki gerçek zamanlı istemcinin (`resources/js/panel/modules/realtime.js`) yapılandırması. Yalnız GENEL
 * değerler taşır (uygulama anahtarı, uç, izinli kanal adları); gizli anahtar asla istemciye gitmez. Yapılandırma
 * sayfaya `<meta name="panel-realtime">` olarak gömülür: satır içi betik yoktur (CSP uyumlu).
 */
final class RealtimeClientConfig
{
    /**
     * Oturum açmış kullanıcı için istemci yapılandırması; misafirde null.
     *
     * @return array<string, mixed>|null
     */
    public static function forUser(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        $enabled = (bool) config('panel.realtime.enabled') && filled(config('broadcasting.connections.reverb.key'));

        return [
            'enabled' => $enabled,
            'pollFallbackSeconds' => (int) config('panel.realtime.poll_fallback_seconds', 20),
            'pollBaselineSeconds' => (int) config('panel.realtime.poll_baseline_seconds', 90),
            ...($enabled ? [
                'key' => (string) config('broadcasting.connections.reverb.key'),
                'host' => (string) config('broadcasting.connections.reverb.options.host'),
                'port' => (int) config('broadcasting.connections.reverb.options.port'),
                'scheme' => (string) config('broadcasting.connections.reverb.options.scheme'),
                'channels' => PanelChannelAuthorizer::channelsFor($user),
            ] : []),
        ];
    }

    /** `<head>` içine basılacak meta etiketi; misafirde boş. */
    public static function metaTag(?User $user): HtmlString
    {
        $config = self::forUser($user);

        return new HtmlString($config === null
            ? ''
            : '<meta name="panel-realtime" content="'.e((string) json_encode($config, JSON_THROW_ON_ERROR)).'">');
    }
}
