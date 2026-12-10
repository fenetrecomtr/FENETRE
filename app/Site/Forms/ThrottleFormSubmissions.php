<?php

namespace App\Site\Forms;

use App\Enums\Cms\FormKey;
use App\Site\Settings\SiteSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Form gönderimi hız sınırı: istemci (IP) + form başına dakikada en çok `forms_rate_limit` gönderim.
 * Sınır ayardan gelir; ayar boşsa `config('site.forms.rate_limit_per_minute')` kullanılır. Aşımda form, girilen değerler ve hız sınırı iletisiyle aynı sayfada 429 durum koduyla yeniden çizilir
 * (`FormFailureResponder`); `Retry-After` başlığı eklenir.
 */
final class ThrottleFormSubmissions
{
    public function __construct(
        private readonly SiteSettings $settings,
        private readonly FormFailureResponder $failures,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $form = FormKey::tryFrom((string) $request->route('form'));
        $limit = max(1, $this->settings->forms_rate_limit ?: (int) config('site.forms.rate_limit_per_minute'));
        $key = 'site-form:'.sha1($request->ip().'|'.$request->route('form'));

        if ($form !== null && RateLimiter::tooManyAttempts($key, $limit)) {
            $response = $this->failures->respond($request, $form, [], __('site_ui.forms.errors.rate_limited'), 429);
            $response->headers->set('Retry-After', (string) RateLimiter::availableIn($key));

            return $response;
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
