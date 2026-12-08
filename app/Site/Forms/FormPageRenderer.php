<?php

namespace App\Site\Forms;

use App\Models\Cms\Page;
use App\Site\Rendering\HandlerRegistry;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Rendering\SiteRenderer;
use App\Site\Routing\PathNormalizer;
use App\Site\Routing\RouteOutcome;
use App\Site\Routing\RouteResolver;
use App\Support\DesignSystem\ErrorSummary;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Hatalı gönderilen formu, kullanıcının bulunduğu içerik sayfasında (gizli `return_to` alanı) yeniden çizer: aynı
 * işleyici, aynı bloklar, aynı sayfa kabuğu; yalnız form girilen değerler ve hata iletileriyle gelir (bkz. `FormOutcomes`).
 * Sayfa çözülemezse ya da sayfada o form yer almıyorsa tek başına form sayfası (`FormPages::standalone`) çizilir.
 *
 * Yanıt kişisel veri yansıttığı için asla önbelleğe girmez ve dizinlenmez.
 */
final class FormPageRenderer
{
    public function __construct(
        private readonly RouteResolver $resolver,
        private readonly HandlerRegistry $handlers,
        private readonly SiteRenderer $renderer,
        private readonly FormOutcomes $outcomes,
        private readonly FormPages $pages,
    ) {}

    public function render(Request $request, FormOutcome $outcome, string $locale, int $status): Response
    {
        $this->outcomes->remember($outcome);
        // Yalnız "tekrar gönderin" (belirteç yenileme) bir hata değildir: başlık ön ek almaz.
        $request->attributes->set(ErrorSummary::REQUEST_FLAG, array_diff(array_keys($outcome->errors), ['form_token']) !== []);

        $path = PathNormalizer::normalize((string) $request->input('return_to'));
        $response = $this->renderOrigin($request, $locale, $path, $status);

        if ($response === null) {
            $this->outcomes->resetRendered();
            $context = new SiteContext($locale, 'forms/'.$outcome->form->value, null, 'form', [], false);
            $response = $this->renderer->render($request, $context, $this->pages->standalone($context, $outcome->form, $status));
        }

        // Başarılı çizim (durum 200) için çıkan başlık, hata durumlarında `SiteRenderer` tarafından zaten konur.
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    /** Gönderimin geldiği içerik sayfası; çözülemez ya da formu göstermezse null. */
    private function renderOrigin(Request $request, string $locale, string $path, int $status): ?Response
    {
        $resolution = $this->resolver->resolve($locale, $path);

        if ($resolution->outcome !== RouteOutcome::Found) {
            return null;
        }

        $class = Relation::getMorphedModel((string) $resolution->routableType);
        $subject = $class === null ? null : $class::query()->find($resolution->routableId);

        if (! $subject instanceof Page) {
            return null;
        }

        $context = new SiteContext($locale, $path, $subject, $subject->kind->value, [], false);
        $handler = $this->handlers->for($context);

        if ($handler === null) {
            return null;
        }

        try {
            $page = $handler->handle($context);
            $response = $this->renderer->render($request, $context, $this->uncached($page, $status));
        } catch (NotFoundHttpException) {
            return null;
        }

        return $this->outcomes->wasRendered() ? $response : null;
    }

    /** Aynı sayfa, hata durumu koduyla ve önbelleğe girmeyecek biçimde. */
    private function uncached(SitePage $page, int $status): SitePage
    {
        return new SitePage(...[...get_object_vars($page), 'status' => $status, 'cacheable' => false]);
    }
}
