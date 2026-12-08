<?php

namespace App\Http\Controllers\Comms;

use App\Http\Controllers\Controller;
use App\Services\Comms\Preferences\ContactPreferenceService;
use App\Services\Comms\Preferences\PreferenceTarget;
use App\Services\Comms\Preferences\UnsubscribeLinkSigner;
use App\Support\Panel\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;

/**
 * Müşterinin e-posta tercih sayfası ve tek tıkla çıkış ucu. Oturum açmadan, yalnız imzalı bağlantıyla çalışır.
 *
 * GET yalnız sayfayı gösterir; değişikliği her zaman POST yapar (aynı imzalı adres) (e-posta tarayıcılarının bağlantıyı önceden açması
 * aboneliği değiştiremez). Tek tıkla çıkış (RFC 8058) yalnız bağlantıdaki kategoriyi kapatır. Zorunlu kategoriler
 * (güvenlik, hesap, faturalama) sayfada yalnız bilgi olarak görünür ve kapatılamaz. Sayfa dizinlenmez ve yönlendiren
 * adres paylaşılmaz.
 */
final class ContactPreferenceController extends Controller
{
    public function __construct(
        private readonly UnsubscribeLinkSigner $signer,
        private readonly ContactPreferenceService $preferences,
    ) {}

    public function show(Request $request, string $token): Response
    {
        $target = $this->target($token);

        return $this->page($target, $request->fullUrl(), saved: false);
    }

    public function update(Request $request, string $token): Response
    {
        $target = $this->target($token);

        foreach (ContactPreferenceService::MANAGEABLE as $category) {
            $this->preferences->set($target->contactType, $target->contactId, $category, $request->boolean('subscribe.'.$category->value), 'preference_page', $request->ip());
        }

        return $this->page($target, $request->fullUrl(), saved: true);
    }

    /** Tarayıcıda açılan tek tıkla çıkış bağlantısı: değişiklik yapmadan tercih sayfasına götürür. */
    public function oneClickPage(string $token): RedirectResponse
    {
        $target = $this->target($token);

        return redirect()->to($this->signer->pageUrl($target->contactType, $target->contactId, $target->locale));
    }

    /** RFC 8058: posta istemcisi `List-Unsubscribe=One-Click` gövdesiyle POST eder; yalnız bağlantıdaki kategori kapanır. */
    public function oneClick(Request $request, string $token): Response
    {
        $target = $this->target($token);

        abort_unless($request->input('List-Unsubscribe') === 'One-Click' && $target->category !== null, 400);

        $this->preferences->set($target->contactType, $target->contactId, $target->category, false, 'one_click', $request->ip());

        return response('', 200)->withHeaders($this->privacyHeaders());
    }

    private function target(string $token): PreferenceTarget
    {
        return $this->signer->resolve($token) ?? abort(404);
    }

    private function page(PreferenceTarget $target, string $action, bool $saved): Response
    {
        $locale = array_key_exists($target->locale, (array) config('locales.supported')) ? $target->locale : (string) config('locales.default');
        App::setLocale($locale);

        $categories = collect(ContactPreferenceService::MANAGEABLE)->map(fn ($category): array => [
            'key' => $category->value,
            'label' => $category->label(),
            'subscribed' => $this->preferences->isSubscribed($target->contactType, $target->contactId, $category),
        ])->all();

        return response()->view('comms.preferences', [
            'locale' => $locale,
            'brand' => Brand::name(),
            'action' => $action,
            'categories' => $categories,
            'saved' => $saved,
        ])->withHeaders($this->privacyHeaders());
    }

    /** @return array<string, string> */
    private function privacyHeaders(): array
    {
        return ['X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store, private'];
    }
}
