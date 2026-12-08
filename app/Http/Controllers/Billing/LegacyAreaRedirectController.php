<?php

namespace App\Http\Controllers\Billing;

use App\Services\Accounts\AccountUrls;
use App\Services\Accounts\CustomerAreaUrls;
use App\Services\Accounts\CustomerSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Eski `/billing/...` adreslerini müşteri alanının dile özel adreslerine yönlendirir. Hedefin dili hesabın dilidir
 * (oturum yoksa tarayıcı tercihi); dile bağlı olduğu için yönlendirme kalıcı değil geçicidir. İmzalı belge indirme
 * adresi taşınamaz (imza yolu kapsar): `/billing/download/...` bulunamadı yanıtı verir.
 */
final class LegacyAreaRedirectController extends BillingController
{
    /** Eski yol => yeni sayfa anahtarı (`CustomerAreaUrls::PAGES`). */
    private const PAGES = [
        '' => 'home',
        'licenses' => 'licenses',
        'subscription' => 'subscription',
        'invoices' => 'invoices',
        'history' => 'history',
        'profile' => 'profile',
    ];

    public function __construct(
        private readonly CustomerSession $sessions,
        private readonly CustomerAreaUrls $area,
        private readonly AccountUrls $accounts,
    ) {}

    public function __invoke(Request $request, ?string $path = null): RedirectResponse
    {
        $path = trim((string) $path, '/');
        $locale = $this->accounts->locale($this->sessions->current($request)->locale ?? $this->accounts->preferredLocale($request));

        if (preg_match('#^invoices/([0-9A-HJKMNP-TV-Z]{26})/pdf$#i', $path, $match) === 1) {
            return redirect()->away($this->area->url('invoice', $locale, ['invoice' => $match[1]]));
        }

        abort_unless(array_key_exists($path, self::PAGES), 404);

        $query = array_filter($request->query(), is_scalar(...));

        return redirect()->away($this->area->url(self::PAGES[$path], $locale, [], $query));
    }
}
