<?php

namespace App\Site\Audit;

use App\Models\Cms\CatalogProfileTranslation;
use App\Models\Cms\ContentTranslation;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\PostTranslation;
use App\Site\Routing\RouteOutcome;
use App\Site\Routing\RouteResolver;
use App\Site\Routing\SiteUrlPolicy;
use App\Support\Panel\PanelPath;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Yayımlı içerik bloklarındaki site içi bağlantıları sınar. Bağlantılar bağlantı alanlarından (`url`, `cta_url`, `link`, `href`)
 * ve zengin metindeki `href` değerlerinden çıkarılır. Adres `SiteUrlPolicy` ile (dil, yol) çiftine ayrılır: ana dil öneksizdir,
 * dolayısıyla öneksiz adres de denetlenir. Kayıtlı bir uca (ödeme, destek, durum, arama...) giden, dosya benzeri ya da teknik
 * adres sağlamdır; kalanlar yol dizininde bulunmalı ya da yönlendirilmelidir (404/410 veren hedef kırıktır).
 */
final class InternalLinkAuditor
{
    /** Denetlenmeyen ilk yol parçaları (panel, API, derleme çıktıları, depolama ve diğer teknik uçlar). */
    private const SKIPPED_PREFIXES = [PanelPath::DEFAULT, 'api', 'build', 'storage', 'livewire', 'pwa', 'sitemaps', '_preview', 'hooks', '.well-known'];

    /** İçeriği yol dizininden çözen yakalayıcı rotalar: bunlarla eşleşmek hedefin var olduğunu göstermez. */
    private const CATCH_ALL_ROUTES = ['site.page', 'seo.text-file'];

    /** Düz değeri adres olan blok alanları. */
    private const LINK_FIELD_PATTERN = '/(?:^|_)(?:url|link|href)$/';

    public function __construct(
        private readonly RouteResolver $resolver,
        private readonly SiteUrlPolicy $policy,
        private readonly Router $router,
    ) {}

    /**
     * @return list<array{content: string, locale: string, url: string}> Kırık bağlantılar.
     */
    public function run(): array
    {
        $broken = [];

        foreach ([PageTranslation::class, PostTranslation::class, CatalogProfileTranslation::class] as $class) {
            foreach ($class::query()->with($class::contentRelation())->published()->lazyById() as $translation) {
                if (! $translation->hasAvailableContent()) {
                    continue;
                }

                foreach ($this->links($translation) as $url) {
                    if (! $this->resolves($url)) {
                        $broken[] = ['content' => $translation->displayTitle(), 'locale' => $translation->locale, 'url' => $url];
                    }
                }
            }
        }

        return $broken;
    }

    /**
     * İçeriğin benzersiz site içi bağlantıları.
     *
     * @return list<string>
     */
    private function links(ContentTranslation $translation): array
    {
        // Model özniteliği başvuruyla gezilemez; blokların kopyası taranır.
        $blocks = $translation->blocks;
        $links = [];

        array_walk_recursive($blocks, function (mixed $value, int|string $field) use (&$links): void {
            if (! is_string($value)) {
                return;
            }

            if (preg_match_all('/href="([^"]+)"/i', $value, $matches) > 0) {
                array_push($links, ...array_map('html_entity_decode', $matches[1]));
            } elseif (preg_match(self::LINK_FIELD_PATTERN, (string) $field) === 1) {
                $links[] = $value;
            }
        });

        // Yalnız kök göreli adresler site içidir (`//alan` protokol göreli dış adrestir).
        return array_values(array_unique(array_filter($links, fn (string $link): bool => preg_match('#^/(?!/)#', $link) === 1)));
    }

    /** Bağlantının hedefi var mı? */
    private function resolves(string $url): bool
    {
        $path = (string) strtok($url, '?#');

        if (in_array(explode('/', trim($path, '/'))[0], [...self::SKIPPED_PREFIXES, PanelPath::current()], true) || $this->matchesEndpoint($path)) {
            return true;
        }

        [$locale, $rest] = $this->policy->split($path);

        if ($this->policy->isFileLike($rest)) {
            return true;
        }

        return in_array($this->resolver->resolve($locale, $rest)->outcome, [RouteOutcome::Found, RouteOutcome::Redirect], true);
    }

    /** Adres, yakalayıcı olmayan kayıtlı bir GET ucuna mı gidiyor? */
    private function matchesEndpoint(string $path): bool
    {
        try {
            $route = $this->router->getRoutes()->match(Request::create($path));
        } catch (NotFoundHttpException|MethodNotAllowedHttpException) {
            return false;
        }

        return ! $route->isFallback && ! in_array($route->getName(), self::CATCH_ALL_ROUTES, true);
    }
}
