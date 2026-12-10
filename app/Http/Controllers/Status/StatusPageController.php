<?php

namespace App\Http\Controllers\Status;

use App\Http\Controllers\Controller;
use App\Services\Monitoring\Status\Page\StatusPage;
use App\Services\Monitoring\Status\Page\StatusPagePresenter;
use App\Services\Monitoring\Status\Page\StatusPageRenderer;
use App\Services\Monitoring\Status\StatusSnapshotBuilder;
use App\Support\Seo\SiteIdentity;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halka açık durum sayfasının HTML uçları: özet, olay ayrıntısı ve "abonelik isteği alındı" sayfası. Veri yalnız
 * `StatusSnapshotBuilder`dan gelir (gizlilik sınırı); sunum `StatusPagePresenter`da, çizim `StatusPageRenderer`dadır.
 * Özet ve olay sayfaları kısa süreli önbelleğe girer; sürüm, bileşen/olay/bakım değişince `StatusCache` ile artar.
 */
final class StatusPageController extends Controller
{
    public function __construct(
        private readonly StatusSnapshotBuilder $snapshots,
        private readonly StatusPagePresenter $presenter,
        private readonly StatusPageRenderer $renderer,
        private readonly SiteIdentity $site,
    ) {}

    public function show(Request $request): Response
    {
        $locale = app()->getLocale();

        return $this->renderer->cached($request, 'html:summary', fn (): StatusPage => new StatusPage(
            view: 'status.pages.show',
            title: __('monitoring_status.page.title'),
            description: __('monitoring_status.page.description', ['site' => $this->site->name()]),
            data: $this->presenter->summary($this->snapshots->build($locale)),
            indexable: true,
        ));
    }

    /** Olay ayrıntısı; yayımlanmamış ya da olmayan olay 404 verir (hiçbir ayrıntı sezdirilmez). */
    public function incident(Request $request, string $incident): Response
    {
        // Kimlik (ULID) kanonik büyük harfle yazılır; küçük harfli varyant aynı olayın ikinci önbellek girdisini açmasın.
        abort_if(strtoupper($incident) !== $incident, 404);

        return $this->renderer->cached($request, 'html:incident:'.$incident, function () use ($incident): StatusPage {
            $view = $this->snapshots->incident($incident, app()->getLocale());

            abort_if($view === null, 404);

            return new StatusPage(
                view: 'status.pages.incident',
                title: $view->title,
                description: $view->updates === [] ? null : $view->updates[0]->body,
                data: $this->presenter->incidentDetail($view),
                indexable: true,
                breadcrumbs: [
                    ['name' => __('monitoring_status.page.title'), 'url' => route('status.show')],
                    ['name' => $view->title, 'url' => route('status.incident', ['incident' => $view->id])],
                ],
            );
        });
    }

    /** Abonelik isteği sonrası "e-postanızı kontrol edin" sayfası: adres sistemde olsa da olmasa da aynıdır. */
    public function received(Request $request): Response
    {
        return $this->renderer->private($request, $this->notice('received'));
    }

    /** Başlık ve açıklaması `status.subscription.{state}` anahtarlarından gelen sade bilgi sayfası. */
    public static function notice(string $state, int $status = 200, ?string $action = null): StatusPage
    {
        return new StatusPage(
            view: 'status.pages.notice',
            title: __("site_support_status.status.subscription.{$state}.title"),
            description: __("site_support_status.status.subscription.{$state}.description"),
            data: ['state' => $state, 'action' => $action],
            status: $status,
        );
    }
}
