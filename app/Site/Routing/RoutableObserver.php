<?php

namespace App\Site\Routing;

use Illuminate\Database\Eloquent\Model;

/**
 * Yol dizinini içerik kaydıyla eşitler: sayfa/yazı/kategori/etiket/yazar/profil kaydedilince, silinince
 * ve geri yüklenince yolları yeniden hesaplanır. Yayın akışı dışındaki doğrudan kayıtlar (örn. yazarı
 * pasifleştirmek, kategori slug'ını değiştirmek) bu sayede dizinde eski yol bırakmaz.
 */
final class RoutableObserver
{
    public function __construct(private readonly SiteRouteRegistrar $routes) {}

    public function saved(Model $content): void
    {
        $this->routes->syncWithDependents($content);
    }

    /** Yumuşak ya da kalıcı silme: içeriğin yolu (ve altındakilerin) dizinden düşer. */
    public function deleted(Model $content): void
    {
        $this->routes->syncWithDependents($content);

        if (! method_exists($content, 'trashed') || ! $content->trashed()) {
            $this->routes->release($content);
        }
    }

    public function restored(Model $content): void
    {
        $this->routes->syncWithDependents($content);
    }
}
