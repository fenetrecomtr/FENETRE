<?php

namespace App\Http\Responses;

use App\Services\Accounts\AccountUrls;
use App\Services\Accounts\CustomerAreaUrls;
use App\Services\Billing\Portal\PortalNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Uzun süre açık kalan hesap ya da müşteri alanı formu (CSRF jetonu düşmüş): boş "419" sayfası yerine, hiçbir şeyin
 * kaydedilmediği açıkça söylenir ve aynı form yeni jetonla açılır. Müşteri alanında oturum da düştüyse hedef sayfanın
 * kapısı girişe gönderir ve girişten sonra oraya döner.
 */
final class StaleSubmission
{
    /** Müşteri alanı form eylemi => gönderildiği sekme; listede olmayan eylemler abonelik sekmesindendir. */
    private const ORIGIN_TABS = ['profile.update' => 'profile', 'support-new.store' => 'support-new'];

    public function __construct(
        private readonly AccountUrls $urls,
        private readonly CustomerAreaUrls $area,
    ) {}

    public function render(Request $request): ?RedirectResponse
    {
        // Jetonsuz istek eskimiş bir form değildir (site dışından gönderim): çerçevenin yalın 419 yanıtı kalır.
        if (! $request->has('_token')) {
            return null;
        }

        $route = (string) $request->route()?->getName();

        if (str_starts_with($route, 'account.')) {
            return $this->account($request, $route);
        }

        $parsed = $this->area->parse($route);

        if ($parsed === null) {
            return null;
        }

        [$page, $locale] = $parsed;
        $tab = self::ORIGIN_TABS[$page] ?? PortalNavigation::TABS['subscription']['page'];

        // Talep yanıtı ve çözüldü işareti, ait olduğu talebin sayfasına döner.
        $target = in_array($page, ['support-reply', 'support-resolve'], true)
            ? $this->area->url('support-ticket', $locale, ['ticket' => (string) $request->route('ticket')])
            : $this->area->url($tab, $locale);

        return redirect()->away($target, 303)
            ->withInput($request->except('_token'))
            ->withErrors(['form' => __('site_customer_area.errors.stale_form')]);
    }

    private function account(Request $request, string $route): RedirectResponse
    {
        [, $page] = explode('.', $route);
        $locale = $this->urls->locale((string) last(explode('.', $route)));
        $message = __('accounts.errors.stale', [], $locale);
        $tokenPage = str_contains($route, '.confirm.') || str_starts_with($route, 'account.reset.');
        $query = $request->getQueryString();

        $target = match (true) {
            $tokenPage => rtrim($request->url(), '/').'/'.($query === null ? '' : '?'.$query),
            $page === 'logout' => $this->urls->url('login', $locale),
            default => $this->urls->url($page, $locale),
        };

        return redirect()->away($target, 303)
            ->withInput($request->only('name', 'email'))
            ->withErrors(['email' => $message]);
    }
}
