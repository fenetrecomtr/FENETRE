<?php

namespace App\Http\Controllers\Support;

use App\Http\Requests\Support\CsatSubmissionRequest;
use App\Services\Support\Portal\CsatService;
use App\Services\Support\Portal\Data\PortalPage;
use App\Services\Support\Portal\PortalPageRenderer;
use App\Support\Seo\SiteIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memnuniyet anketi. Sayfayı AÇMAK puan kaydetmez (e-posta tarayıcıları bağlantıları önceden açabilir);
 * puan yalnız form gönderimiyle (POST) yazılır ve anket tek kullanımlıktır.
 */
class CsatController
{
    public function __construct(
        private readonly CsatService $csat,
        private readonly PortalPageRenderer $pages,
        private readonly SiteIdentity $identity,
    ) {}

    /**
     * Anket sayfası. Açık anket puan formunu, cevaplanmış anket teşekkürü gösterir; bilinmeyen ve süresi dolmuş
     * jeton aynı "geçersiz bağlantı" sayfasını alır (jetonun var olup olmadığı sezdirilmez).
     */
    public function show(Request $request, string $token): Response
    {
        $survey = $this->csat->find($token);
        $state = $survey === null ? 'invalid' : $this->csat->state($survey);

        $view = match ($state) {
            'open' => 'support.pages.csat',
            'answered' => 'support.pages.csat-thanks',
            default => 'support.pages.csat-invalid',
        };
        $title = match ($state) {
            'open' => __('site_support_status.support.csat.title'),
            'answered' => __('site_support_status.support.csat.thanks.title'),
            default => __('site_support_status.support.csat.invalid.title'),
        };

        // Jetonsuz portal ana sayfası: kanonik ve yol basamakları istek host'undan değil yapılandırılmış site adresinden üretilir.
        $home = $this->identity->url(route('support.portal.home', [], false));

        return $this->pages->render($request, new PortalPage(
            view: $view,
            title: $title,
            description: match ($state) {
                'open' => __('site_support_status.support.csat.description'),
                'answered' => __('site_support_status.support.csat.thanks.description'),
                default => __('site_support_status.support.csat.invalid.description'),
            },
            data: [
                'ticketNumber' => $state === 'open' ? $survey->ticket?->ticket_no : null,
                'preselected' => $this->preselectedRating($request),
                'commentLimit' => CsatService::COMMENT_MAX_LENGTH,
                'commentLimitLabel' => Number::format(CsatService::COMMENT_MAX_LENGTH, locale: app()->getLocale()),
            ],
            status: in_array($state, ['open', 'answered'], true) ? 200 : 404,
            // Yolun son basamağı da jetonsuz adresi taşır.
            breadcrumbs: [
                ['name' => __('site_support_status.support.home.title'), 'url' => $home],
                ['name' => $title, 'url' => $home],
            ],
            // Yol gizli jeton taşır: jeton sayfa kaynağındaki kanonik/paylaşım adreslerine girmesin.
            canonicalUrl: $home,
        ));
    }

    public function store(CsatSubmissionRequest $request, string $token): RedirectResponse
    {
        $survey = $this->csat->find($token);

        if ($survey !== null) {
            $this->csat->submit($survey, (int) $request->validated('rating'), $request->validated('comment'));
        }

        return redirect()->route('support.portal.csat', ['token' => $token]);
    }

    /** E-postadaki puan bağlantısı (`?rating=4`) seçimi önceden işaretler; kaydetmez, onay formla gelir. */
    private function preselectedRating(Request $request): ?int
    {
        $rating = filter_var($request->query('rating'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);

        return $rating === false ? null : $rating;
    }
}
