<?php

namespace App\Http\Controllers\Status;

use App\Http\Controllers\Controller;
use App\Models\Monitoring\ComponentSubscriber;
use App\Services\Monitoring\Status\Http\ResolveStatusLocale;
use App\Services\Monitoring\Status\Page\StatusPageRenderer;
use App\Services\Monitoring\Status\Subscriptions\SubscriberStatus;
use App\Services\Monitoring\Status\Subscriptions\SubscriptionService;
use App\Support\Seo\SiteIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Durum sayfası e-posta aboneliği (çift onay). Kayıt isteği adresin sistemde olup olmadığından bağımsız aynı yanıtı
 * verir (adres sızdırmaz). Onay ve çıkış bağlantıları imzalıdır: GET yalnız onay düğmesi olan sayfayı gösterir, değişikliği
 * POST yapar (e-posta tarayıcılarının bağlantıyı önceden açması aboneliği onaylayamaz/iptal edemez); POST ayrıca
 * RFC 8058 tek tıkla çıkışı karşılar. Sonuç sayfaları kişiye özeldir: önbelleğe girmez, dizinlenmez.
 */
final class StatusSubscriptionController extends Controller
{
    /** Gizli tuzak alanı: insan doldurmaz, bot doldurur. */
    private const HONEYPOT = 'website';

    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly SiteIdentity $site,
        private readonly StatusPageRenderer $renderer,
    ) {}

    /** Abonelik isteği: tuzak doluysa sessizce yok sayılır; her durumda "e-postanızı kontrol edin" yanıtı. */
    public function store(Request $request): RedirectResponse|Response
    {
        $locale = $this->locale($request);

        if (filled($request->input(self::HONEYPOT))) {
            return $this->redirectToReceived($locale);
        }

        $validator = Validator::make($request->only('email'), ['email' => ['required', 'string', 'max:190', 'email:rfc']]);

        if ($validator->fails()) {
            return $this->renderer->private($request, StatusPageController::notice('error', 422));
        }

        $this->subscriptions->request((string) $validator->validated()['email'], $locale);

        return $this->redirectToReceived($locale);
    }

    /** Onay düğmesi sayfası (GET): hiçbir şeyi değiştirmez; düğme aynı imzalı adrese POST eder. */
    public function confirmation(Request $request): Response
    {
        return $this->renderer->private($request, StatusPageController::notice('confirm', action: $request->fullUrl()));
    }

    /** Çıkış düğmesi sayfası (GET): hiçbir şeyi değiştirmez; düğme aynı imzalı adrese POST eder. */
    public function cancellation(Request $request): Response
    {
        return $this->renderer->private($request, StatusPageController::notice('unsubscribe', action: $request->fullUrl()));
    }

    /** Onaylar. Bekleyen abonelik değilse (çıkmış ya da bulunamayan) "onay tamamlanamadı" sayfası gösterilir. */
    public function confirm(Request $request, ComponentSubscriber $subscriber): Response
    {
        $this->subscriptions->confirm($subscriber);

        $confirmed = $subscriber->fresh()?->status === SubscriberStatus::Confirmed;

        return $this->renderer->private($request, StatusPageController::notice($confirmed ? 'confirmed' : 'unavailable'));
    }

    public function unsubscribe(Request $request, ComponentSubscriber $subscriber): Response
    {
        $this->subscriptions->unsubscribe($subscriber);

        return $this->renderer->private($request, StatusPageController::notice('unsubscribed'));
    }

    private function redirectToReceived(string $locale): RedirectResponse
    {
        return redirect()->route('status.subscription.received', [ResolveStatusLocale::QUERY => $locale], 303);
    }

    private function locale(Request $request): string
    {
        return (string) $request->attributes->get('status.locale', $this->site->defaultLocale());
    }
}
