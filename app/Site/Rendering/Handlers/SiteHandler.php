<?php

namespace App\Site\Rendering\Handlers;

use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;

/**
 * Bir içerik türünü sayfaya dönüştüren işleyici sözleşmesi.
 *
 * İşleyiciler `App\Site\Rendering\Handlers\**` altına konur ve `HandlerRegistry` tarafından dizinden otomatik bulunur
 * (elle kayıt yok). Bir bağlama birden çok işleyici uyarsa `priority()` en yüksek olan seçilir; çekirdekteki genel
 * sayfa işleyicisi (`PageHandler`) en düşük önceliklidir ve son çaredir. Eşit öncelikli iki işleyici aynı bağlama
 * uyarsa kayıt defteri hata verir: belirsiz seçim sessizce kalmaz.
 */
interface SiteHandler
{
    /** Bu işleyici bağlamı (içerik, tür, sorgu) işleyebilir mi? */
    public function supports(SiteContext $context): bool;

    /** Öncelik; yüksek olan önce seçilir. Genel sayfa işleyicisi 0'dır; türe özgü işleyiciler 100 ve üstünü kullanır. */
    public function priority(): int;

    /**
     * Bağlamdan sayfayı üretir. İçerik bulunamazsa `NotFoundHttpException` fırlatılır (404 yanıtı olur).
     * İşleyici HTML üretmez; veri ve SEO girdisini `SitePage` içinde döndürür.
     */
    public function handle(SiteContext $context): SitePage;
}
