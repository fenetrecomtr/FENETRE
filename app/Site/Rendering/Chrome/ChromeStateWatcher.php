<?php

namespace App\Site\Rendering\Chrome;

use App\Support\Seo\SeoEpoch;
use Illuminate\Support\Facades\Cache;

/**
 * Sayfa kabuğunda ZAMANLA değişen çıktıyı sayfa önbelleğine bildirir. Duyuru bandının başlangıç/bitiş anı ve telif yılı
 * panelde bir kayıt değişmeden de değişir; önbellek anahtarı yalnız `SeoEpoch` sayacına bağlı olduğundan, bu durumlar
 * değişince sayaç elle artırılmalıdır. Zamanlayıcı bunu dakikada bir çağırır (`routes/console/site-chrome.php`).
 */
final class ChromeStateWatcher
{
    private const STATE_KEY = 'site:chrome:time-state';

    public function __construct(private readonly AnnouncementBar $announcement) {}

    /** Zamana bağlı kabuk durumunun özeti: duyuru yayında mı + telif yılı. */
    public function fingerprint(): string
    {
        return ($this->announcement->isLive() ? 'live' : 'idle').':'.now()->year;
    }

    /**
     * Durum son denetimden beri değiştiyse `SeoEpoch` sayacını artırır.
     *
     * @return bool Sayaç artırıldı mı?
     */
    public function sync(): bool
    {
        $fingerprint = $this->fingerprint();

        if (Cache::get(self::STATE_KEY) === $fingerprint) {
            return false;
        }

        Cache::forever(self::STATE_KEY, $fingerprint);
        SeoEpoch::bump();

        return true;
    }
}
