<?php

namespace App\Site\Routing;

use App\Models\Cms\Redirect;
use InvalidArgumentException;

/**
 * Yönlendirme hedefi güvenliği: yalnız site içi yol (`/...`) ya da izinli alan adlarındaki http(s) adresi.
 * `javascript:` gibi şemalar ve açık yönlendirme (izinsiz dış alan adı) reddedilir; kendine yönlendirme döngüdür.
 */
final class RedirectTargetValidator
{
    public function assertValid(Redirect $redirect): void
    {
        if ($redirect->status_code->isGone()) {
            $redirect->to_url = null;

            return;
        }

        $target = trim((string) $redirect->to_url);

        if ($target === '') {
            throw new InvalidArgumentException(__('cms.errors.redirect_target_required'));
        }

        if (str_starts_with($target, '/')) {
            if (! SafeInternalPath::isSafe($target)) {
                throw new InvalidArgumentException(__('cms.errors.redirect_target_invalid'));
            }

            $this->assertNotLoop($redirect, $target);

            return;
        }

        $parts = parse_url($target);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || ! in_array($host, $this->allowedHosts(), true)) {
            throw new InvalidArgumentException(__('cms.errors.redirect_target_invalid'));
        }
    }

    /** @return list<string> */
    private function allowedHosts(): array
    {
        return array_values(array_map('strtolower', (array) config('site.redirect_allowed_hosts')));
    }

    /**
     * Hedef, kuralın eşleştiği (dil, dil köküne göre yol) çiftinin kendisiyse yönlendirme sonsuz döngüdür. Hedef,
     * kuralın eşleştirmesiyle aynı biçimde (`SiteUrlPolicy::split`: ana dilde önek yok, diğer dillerde `/en/...`) çözülür;
     * `*` kapsamlı kural her dilde uygulandığından hedefin dili ne olursa olsun yolu eşleşirse döngüdür.
     */
    private function assertNotLoop(Redirect $redirect, string $target): void
    {
        [$targetLocale, $targetPath] = app(SiteUrlPolicy::class)->split($target);

        $sameScope = $redirect->locale_scope === '*' || $redirect->locale_scope === $targetLocale;

        if ($sameScope && PathNormalizer::normalize((string) $redirect->from_path) === $targetPath) {
            throw new InvalidArgumentException(__('cms.errors.redirect_loop'));
        }
    }
}
