<?php

namespace App\Site\Forms;

use App\Enums\Cms\FormKey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reddedilen form gönderiminin (doğrulama hatası, geçersiz belirteç, hız sınırı) yanıtı: formu, girilen değerler ve hata
 * iletileriyle aynı sayfada yeniden çizer (`FormPageRenderer`). Oturum ve flash kullanılmaz; durum yalnız bu yanıtta yaşar.
 *
 * Durum kodları:
 *  - 422: alan hatası ya da bot doğrulaması başarısız,
 *  - 429: hız sınırı aşıldı,
 *  - 200: yalnızca belirteç geçersiz/eskimiş/tüketilmiş. JS kapalıyken belirteç sayfaya basılamaz (sayfa önbelleğe girer);
 *    bu yüzden ilk gönderim burada geri çevrilir ve form, girilen değerler korunarak TAZE belirteçle yeniden basılır. Kullanıcı
 *    "tekrar gönderin" iletisini görür; ikinci gönderim kabul edilir. Alan hatası olmadığı için hata kodu verilmez.
 *
 * Her yeniden çizimde taze belirteç eklenir: denetim sırasında önceki belirteç tüketilmiş olabilir.
 */
final class FormFailureResponder
{
    /** Yeniden gönderimde korunmayan alanlar: belirteç, bot doğrulama yanıtı ve tuzak alanı. */
    private const EXCLUDED = ['form_token', FormCaptcha::FIELD, FormToken::HONEYPOT, 'return_to', 'consent_version', '_token'];

    public function __construct(
        private readonly FormToken $tokens,
        private readonly FormPageRenderer $renderer,
    ) {}

    /**
     * @param  array<string, list<string>>  $errors  Alan => hata iletileri.
     * @param  string|null  $summary  Formun üstünde gösterilecek ileti; boşsa durumdan türetilir.
     */
    public function respond(Request $request, FormKey $form, array $errors, ?string $summary = null, int $status = 422): Response
    {
        $locale = (string) $request->route('siteLocale');
        $tokenOnly = $errors !== [] && array_keys($errors) === ['form_token'];

        $outcome = new FormOutcome(
            form: $form,
            old: $this->old($request),
            errors: $errors,
            notice: $summary ?? $this->notice($errors, $tokenOnly, $locale),
            token: $this->tokens->issue($form, $locale),
        );

        return $this->renderer->render($request, $outcome, $locale, $tokenOnly ? 200 : $status);
    }

    /**
     * Genel ileti: belirteç/bot doğrulaması iletisi ya da "formda hata var" özeti.
     *
     * @param  array<string, list<string>>  $errors
     */
    private function notice(array $errors, bool $tokenOnly, string $locale): ?string
    {
        if ($tokenOnly) {
            return Lang::string('site_forms.notices.resubmit', [], $locale);
        }

        if (isset($errors['captcha'])) {
            return $errors['captcha'][0];
        }

        return $errors === [] ? null : Lang::string('site_forms.notices.invalid', [], $locale);
    }

    /**
     * Kullanıcının girdiği değerler; yalnız metin alanları, kontrol karakterleri temizlenmiş ve kırpılmış olarak.
     *
     * @return array<string, string>
     */
    private function old(Request $request): array
    {
        $old = [];

        foreach ($request->except(self::EXCLUDED) as $field => $value) {
            if (is_string($value)) {
                $old[(string) $field] = mb_substr($value, 0, 5000);
            }
        }

        return $old;
    }
}
