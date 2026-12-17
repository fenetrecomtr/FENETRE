<?php

namespace App\Providers;

use App\Models\Cms\Author;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\CatalogProfileTranslation;
use App\Models\Cms\FaqGroup;
use App\Models\Cms\FaqItem;
use App\Models\Cms\FeatureGroup;
use App\Models\Cms\FeatureRow;
use App\Models\Cms\FormSubmission;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\NotFoundHit;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\Post;
use App\Models\Cms\PostCategory;
use App\Models\Cms\PostTranslation;
use App\Models\Cms\Redirect;
use App\Models\Cms\Revision;
use App\Models\Cms\Screenshot;
use App\Models\Cms\Tag;
use App\Policies\CmsCatalogProfilePolicy;
use App\Policies\CmsFaqPolicy;
use App\Policies\CmsFeaturePolicy;
use App\Policies\CmsFormSubmissionPolicy;
use App\Policies\CmsMediaPolicy;
use App\Policies\CmsMenuItemPolicy;
use App\Policies\CmsMenuPolicy;
use App\Policies\CmsPagePolicy;
use App\Policies\CmsPostPolicy;
use App\Policies\CmsRedirectPolicy;
use App\Policies\CmsRevisionPolicy;
use App\Policies\CmsTaxonomyPolicy;
use App\Site\Blocks\BlockRegistry;
use App\Site\Performance\PerformanceServiceProvider;
use App\Site\Publishing\Events\ScheduledPublishFailed;
use App\Site\Publishing\Listeners\NotifyScheduledPublishFailure;
use App\Site\Rendering\HandlerRegistry;
use App\Site\Rendering\Sections\SectionMapperRegistry;
use App\Site\Routing\RoutableObserver;
use App\Site\Routing\RouteForwarder;
use App\Site\Routing\TranslationObserver;
use App\Site\Search\SiteSearchServiceProvider;
use App\Site\Seo\SiteSeoServiceProvider;
use App\Site\Settings\SiteSettings;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Herkese açık site (CMS): blok kayıt defteri, yol dizini gözlemcileri, morph takma adları,
 * politikalar ve ayar sınıfı.
 *
 * Bloklar (`app/Site/Blocks/*Block.php`), sayfa işleyicileri ve section eşleyicileri dizinden otomatik bulunur:
 * yeni blok, işleyici ya da eşleyici için bu sınıf DEĞİŞMEZ.
 */
class SiteServiceProvider extends ServiceProvider
{
    /** Yol dizinine giren ve kaydedildikçe dizini eşitleyen içerik modelleri. */
    private const ROUTABLES = [Page::class, Post::class, PostCategory::class, Tag::class, Author::class, CatalogProfile::class];

    /** Dil satırı modelleri: yolu etkileyen alanlar değişince dizin eşitlenir. */
    private const TRANSLATIONS = [PageTranslation::class, PostTranslation::class, CatalogProfileTranslation::class];

    /** Model => politika. Politikalar `App\Models\Cms` altında otomatik keşfedilemediğinden açıkça bağlanır. */
    private const POLICIES = [
        Page::class => CmsPagePolicy::class,
        Post::class => CmsPostPolicy::class,
        PostCategory::class => CmsTaxonomyPolicy::class,
        Tag::class => CmsTaxonomyPolicy::class,
        Author::class => CmsTaxonomyPolicy::class,
        CatalogProfile::class => CmsCatalogProfilePolicy::class,
        Menu::class => CmsMenuPolicy::class,
        MenuItem::class => CmsMenuItemPolicy::class,
        FaqGroup::class => CmsFaqPolicy::class,
        FaqItem::class => CmsFaqPolicy::class,
        FeatureGroup::class => CmsFeaturePolicy::class,
        FeatureRow::class => CmsFeaturePolicy::class,
        Screenshot::class => CmsMediaPolicy::class,
        Media::class => CmsMediaPolicy::class,
        Redirect::class => CmsRedirectPolicy::class,
        NotFoundHit::class => CmsRedirectPolicy::class,
        FormSubmission::class => CmsFormSubmissionPolicy::class,
        Revision::class => CmsRevisionPolicy::class,
    ];

    /** Servis bağlarını ve ayar sınıfını kaydeder. */
    public function register(): void
    {
        $this->app->singleton(BlockRegistry::class);

        // Sayfa işleyicileri (`Rendering/Handlers/**`) ve section eşleyicileri (`Rendering/Sections/**`) dizinden otomatik bulunur.
        $this->app->singleton(HandlerRegistry::class);
        $this->app->singleton(SectionMapperRegistry::class);

        // Hizmet işçisi betiği ara katmanı kendi sağlayıcısında bağlanır.
        $this->app->register(PerformanceServiceProvider::class);

        // SEO/GEO içerik kaynakları ve site araması kendi sağlayıcılarında bağlanır.
        $this->app->register(SiteSeoServiceProvider::class);
        $this->app->register(SiteSearchServiceProvider::class);

        // Ayar sınıfı `app/Settings` dışında yaşar (alan klasörü `app/Site`); otomatik keşif dizinine girmediği için eklenir.
        config()->set('settings.settings', [
            ...config('settings.settings', []),
            SiteSettings::class,
        ]);

        // spatie bağlarını kendi `register()` aşamasında, bu sağlayıcıdan ÖNCE kurar; bu yüzden ayar sınıfı orada
        // bağlanmaz. İstek başına tek nesne (ve tek `settings` sorgusu) için kapsamlı olarak burada bağlanır.
        $this->app->scoped(SiteSettings::class);
        $this->app->scoped(RouteForwarder::class);
    }

    /** Morph takma adları, politikalar ve yol dizini gözlemcilerini başlatır. */
    public function boot(): void
    {
        // Tek ağ: takma ad = `site_routes.routable_type`, `cms_revisions.revisionable_type`, `seo_meta.seoable_type`.
        // Katalog (plan/modül) ve diğer alanların kayıtları bozulmasın diye zorlamasız `morphMap` kullanılır.
        Relation::morphMap([
            'cms_page' => Page::class,
            'cms_post' => Post::class,
            'cms_post_category' => PostCategory::class,
            'cms_tag' => Tag::class,
            'cms_author' => Author::class,
            'cms_catalog_profile' => CatalogProfile::class,
            'cms_faq_group' => FaqGroup::class,
            'cms_screenshot' => Screenshot::class,
        ]);

        foreach (self::POLICIES as $model => $policy) {
            Gate::policy($model, $policy);
        }

        Event::listen(ScheduledPublishFailed::class, NotifyScheduledPublishFailure::class);

        foreach (self::ROUTABLES as $model) {
            $model::observe(RoutableObserver::class);
        }

        foreach (self::TRANSLATIONS as $model) {
            $model::observe(TranslationObserver::class);
        }
    }
}
