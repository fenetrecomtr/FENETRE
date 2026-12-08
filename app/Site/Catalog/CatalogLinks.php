<?php

namespace App\Site\Catalog;

use App\Enums\Cms\CatalogSubject;
use App\Enums\Cms\PageKind;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\Page;
use App\Site\Rendering\SiteContext;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Routing\SiteUrlPolicy;

/**
 * Katalog sayfalarının bağlantıları: plan/modül profilleri, dizin sayfaları, iletişim sayfası ve ödeme adresi.
 * Site içi adreslerin tamamı yol dizininden gelir (slug dile göre değişir); elle yol birleştirilmez.
 */
final class CatalogLinks
{
    public function __construct(
        private readonly RoutePaths $routes,
        private readonly SiteUrlGenerator $urls,
        private readonly SiteUrlPolicy $policy,
        private readonly PageMemo $memo,
    ) {}

    /**
     * Plan ya da modüllerin dildeki yayımlı profil adresleri (tek sorgu çifti).
     *
     * @return array<int, string> Plan/modül kimliği => site yolu; yayımlı profili olmayan yer almaz.
     */
    public function profilePaths(SiteContext $context, CatalogSubject $subject): array
    {
        return $this->memo->remember($context, 'profile-paths:'.$subject->value, function () use ($context, $subject): array {
            $profiles = CatalogProfile::query()->where('profilable_type', $subject->value)->pluck('id', 'profilable_id');
            $paths = $this->routes->for((new CatalogProfile)->getMorphClass(), $profiles->values(), $context->locale);
            $bySubject = [];

            foreach ($profiles as $subjectId => $profileId) {
                if (isset($paths[$profileId])) {
                    $bySubject[(int) $subjectId] = $paths[$profileId];
                }
            }

            return $bySubject;
        });
    }

    /** İletişim sayfasının dildeki adresi; sayfa o dilde yayımda değilse dilin ana sayfası. */
    public function contact(SiteContext $context): string
    {
        return $this->memo->remember($context, 'contact-path', fn (): string => $this->pagePath(PageKind::Contact, $context->locale) ?? $this->policy->path($context->locale));
    }

    /** Katalog türünün dizin sayfası (fiyatlar ya da modüller); yayımda değilse null. */
    public function index(SiteContext $context, CatalogSubject $subject): ?string
    {
        return $this->memo->remember($context, 'index-path:'.$subject->value, fn (): ?string => $this->pagePath($subject->indexPageKind(), $context->locale));
    }

    /**
     * Ödeme sayfası adresi. Parametre adları `billing.checkout` rotasının sözleşmesidir (`plan`, `period`, `currency`, `lang`);
     * fiyat burada taşınmaz, sunucu katalogdan yeniden hesaplar.
     */
    public function checkout(string $planCode, PriceSelection $selection, string $locale): string
    {
        return route('billing.checkout', [
            'plan' => $planCode,
            'period' => $selection->period->value,
            'currency' => $selection->currency,
            'lang' => $locale,
        ], false);
    }

    private function pagePath(PageKind $kind, string $locale): ?string
    {
        $page = Page::query()->where('kind', $kind->value)->first();

        return $page === null ? null : $this->urls->path($page, $locale);
    }
}
