<?php

namespace App\Site\Rendering;

use App\Models\Cms\Page;
use App\Site\Rendering\Handlers\PaginatesList;
use App\Site\Routing\PathNormalizer;
use App\Site\Routing\RedirectHitCounter;
use App\Site\Routing\RouteOutcome;
use App\Site\Routing\RouteResolution;
use App\Site\Routing\RouteResolver;
use App\Site\Routing\SafeInternalPath;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Genel site isteğinin tek giriş noktası: (dil, yol) çiftini yol dizininde çözer ve sonucu yanıta çevirir.
 * Yönlendirme (301/302/307/308) izlenir, kaldırılmış içerik 410, bulunamayan yol 404 verir; bulunan içerik için
 * işleyiciyi `HandlerRegistry` seçer ve `SiteRenderer` basar.
 */
final class PageResponder
{
    public function __construct(
        private readonly RouteResolver $resolver,
        private readonly HandlerRegistry $handlers,
        private readonly SiteRenderer $renderer,
        private readonly NotFoundRecorder $recorder,
        private readonly RedirectHitCounter $hits,
    ) {}

    public function respond(Request $request, string $locale, string $path): Response
    {
        $path = PathNormalizer::normalize($path);
        $resolution = $this->resolver->resolve($locale, $path);

        return match ($resolution->outcome) {
            RouteOutcome::Redirect => $this->redirect($request, $locale, $path, $resolution),
            RouteOutcome::Gone => abort(410),
            RouteOutcome::NotFound => $this->notFound($request, $locale, $path),
            RouteOutcome::Found => $this->found($request, $locale, $path, $resolution),
        };
    }

    /**
     * İçeriğin taslak dahil dil satırını önizleme olarak basar (`PreviewController` imza ve yetkiyi denetledikten sonra).
     * İşleyici yoksa ya da dil satırı yoksa 404 verir; yanıtın indekslenmemesi çağıranın işidir.
     */
    public function preview(Request $request, Model $subject, string $locale): Response
    {
        $context = $this->context($request, $locale, '', $subject, preview: true);
        $handler = $this->handlers->for($context);

        if ($handler === null) {
            throw new NotFoundHttpException;
        }

        return $this->renderer->render($request, $context, $handler->handle($context));
    }

    private function found(Request $request, string $locale, string $path, RouteResolution $resolution): Response
    {
        $class = Relation::getMorphedModel((string) $resolution->routableType);
        $subject = $class === null ? null : $class::query()->find($resolution->routableId);
        $context = $subject === null ? null : $this->context($request, $locale, $path, $subject);
        $handler = $context === null ? null : $this->handlers->for($context);

        // `?page` yalnız sayfalanan listelerde anlam taşır; başka adreste ya da aralık dışında ikinci bir sayfa üretilmez.
        if ($context === null || $handler === null || ($request->query->has('page') && (! $handler instanceof PaginatesList || $context->pageIsOutOfRange()))) {
            return $this->notFound($request, $locale, $path);
        }

        try {
            return $this->renderer->render($request, $context, $handler->handle($context));
        } catch (NotFoundHttpException) {
            return $this->notFound($request, $locale, $path);
        }
    }

    private function context(Request $request, string $locale, string $path, Model $subject, bool $preview = false): SiteContext
    {
        return new SiteContext($locale, $path, $subject, $subject instanceof Page ? $subject->kind->value : $subject->getMorphClass(), $request->query(), $preview);
    }

    private function notFound(Request $request, string $locale, string $path): Response
    {
        $this->recorder->record($request, $locale, $path);

        abort(404);
    }

    private function redirect(Request $request, string $locale, string $path, RouteResolution $resolution): Response
    {
        $target = (string) $resolution->target;

        // Son savunma: veri yolu doğrulamasını (önbellek, içe aktarma, doğrudan DB yazımı) aşmış güvensiz hedef izlenmez.
        if (str_starts_with($target, '/') && ! SafeInternalPath::isSafe($target)) {
            return $this->notFound($request, $locale, $path);
        }

        $query = (string) $request->getQueryString();

        if ($resolution->redirectId !== null) {
            $this->countHit($resolution->redirectId);
        }

        // Yalnız site içi hedeflerde sorgu dizgesi (örn. `?page=2`) taşınır.
        if ($query !== '' && str_starts_with($target, '/') && ! str_contains($target, '?')) {
            $target .= '?'.$query;
        }

        // `redirect()` yardımcısı URL üreticisinden geçer ve sondaki eğik çizgiyi kırpar; kanonik site yolu (`/web-tasarim/`)
        // ikinci bir sıçrama olmadan korunsun diye yanıt doğrudan kurulur. Site içi hedef istek kökeniyle mutlak adrese çevrilir.
        $location = str_starts_with($target, '/') && ! str_starts_with($target, '//') ? $request->getSchemeAndHttpHost().$target : $target;

        return (new RedirectResponse($location, (int) $resolution->status))->header('Cache-Control', 'public, max-age=300');
    }

    private function countHit(int $id): void
    {
        try {
            $this->hits->hit($id);
        } catch (Throwable $exception) {
            // İsabet sayacı yardımcıdır; yönlendirmeyi engellemez.
            report($exception);
        }
    }
}
