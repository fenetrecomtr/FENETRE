<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Billing\Requests\CheckoutRequest;
use App\Http\Responses\CheckoutPageRenderer;
use App\Services\Accounts\AccountThrottle;
use App\Services\Accounts\AccountUrls;
use App\Services\Accounts\PasswordRecoveryService;
use App\Services\Billing\Checkout\CheckoutCatalog;
use App\Services\Billing\Checkout\CheckoutForm;
use App\Services\Billing\Checkout\CheckoutFormBuilder;
use App\Services\Billing\Checkout\CheckoutLegalLinks;
use App\Services\Billing\Checkout\CheckoutOfferLinks;
use App\Services\Billing\Checkout\CheckoutRejected;
use App\Services\Billing\Checkout\CheckoutService;
use App\Services\Billing\Checkout\CheckoutSummary;
use App\Services\Billing\Checkout\CheckoutSummaryPresenter;
use App\Services\Billing\Checkout\ConversionTracker;
use App\Services\Billing\Checkout\ExistingCustomerConflict;
use App\Services\Billing\Checkout\InvoiceKind;
use App\Services\Billing\Checkout\PayerBrowser;
use App\Services\Billing\Checkout\TurnstileVerifier;
use App\Site\Forms\FormToken;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Genel ödeme sayfası: plan/modül/dönem/para birimi seçimi, fatura bilgisi, kupon ve vergi önizlemesi, ardından
 * sağlayıcının barındırılan ödeme sayfasına yönlendirme. Sayfa JavaScript'siz tam çalışır: özet "Özeti Güncelle" düğmesiyle
 * sunucuda yeniden hesaplanır; betik yalnız seçim değişince özeti `summary` ucundan kendiliğinden yeniler ve çift gönderimi engeller.
 * Fiyatı hiçbir zaman istemci belirlemez: özet ve sipariş tutarı sunucuda `CheckoutPreviewer` ile hesaplanır.
 */
final class CheckoutController extends BillingController
{
    /** Formun gösterilmesinden itibaren siparişin kabul edildiği en kısa süre (saniye): bot gönderimlerini ayıklar. */
    private const MIN_FILL_SECONDS = 3;

    /** Gösterim damgasının geçerlilik üst sınırı: bir kez alınan damga süresiz yeniden kullanılamaz. */
    private const MAX_FORM_AGE_SECONDS = 86400;

    public function __construct(
        private readonly CheckoutCatalog $catalog,
        private readonly CheckoutFormBuilder $forms,
        private readonly CheckoutService $checkout,
        private readonly CheckoutSummaryPresenter $summaries,
        private readonly CheckoutPageRenderer $pages,
        private readonly CheckoutLocale $locales,
        private readonly TurnstileVerifier $turnstile,
        private readonly ConversionTracker $tracker,
        private readonly PasswordRecoveryService $recovery,
        private readonly AccountThrottle $throttle,
        private readonly AccountUrls $accounts,
        private readonly CheckoutLegalLinks $legal,
        private readonly CheckoutOfferLinks $offerLinks,
        private readonly PayerBrowser $payers,
    ) {}

    /** Ödeme formu: ilk açılışta sorgu dizesinden (`plan`, `period`, `currency`, `coupon`), hatalı gönderimden dönüşte eski girdiden doldurulur. */
    public function show(Request $request): Response
    {
        $oldInput = $request->session()->getOldInput();
        $fresh = $oldInput === [];
        $input = $fresh ? $request->query->all() : $oldInput;
        $locale = $this->locales->apply($request, $input['lang'] ?? null);
        $form = $this->forms->build($input, $locale, $request->ip());

        // Reddedilen gönderimden dönüşte aynı belirteç korunur: sağlayıcı geçici kapalıysa tekrar deneme ikinci sipariş açmaz.
        $kept = $request->old('checkout_token');
        $token = is_string($kept) && Str::isUlid($kept) ? $kept : (string) Str::ulid();

        // Dönüşüm hunisi: yalnız formun gerçek açılışı sayılır; özet güncelleme ve hatalı gönderim dönüşü tekrar saymaz.
        if ($fresh && $form->selection !== null && $form->preview?->quote !== null) {
            $this->tracker->quoted($token, $form->selection, $form->plan->code);
        }

        return $this->pages->render(
            $request,
            'billing.checkout.index',
            __('site_checkout.page.checkout.title'),
            __('site_checkout.page.checkout.description'),
            [
                'form' => $form,
                'offerLinks' => $form->hasOffer() ? ['pricing' => null, 'contact' => null] : $this->offerLinks->for($locale),
                'token' => $token,
                'renderedAt' => Crypt::encryptString((string) now()->getTimestamp()),
                'captcha' => ['siteKey' => $this->turnstile->siteKey(), 'scriptUrl' => $this->turnstile->scriptUrl(), 'closed' => $this->turnstile->misconfigured()],
                ...$this->legal->for($locale),
                ...$this->summaryData($form),
            ],
            $this->languageLinks($form),
        );
    }

    /**
     * Betik için form parçaları: form değerlerinden sunucuda yeniden hesaplanan özet bloğu ile seçime bağlı seçenek blokları
     * (ek modüller, para birimi, dönemler). Hiçbir şey yazmaz; betik yalnız değişen seçime bağlı parçaları yerine koyar.
     */
    public function summary(Request $request): JsonResponse
    {
        $locale = $this->locales->apply($request, $request->input('lang'));
        $form = $this->forms->build($request->all(), $locale, $request->ip());
        $data = ['form' => $form, 'captcha' => ['closed' => $this->turnstile->misconfigured()], ...$this->summaryData($form)];

        return response()->json(['parts' => [
            'summary' => view('billing.checkout.partials.summary', $data)->render(),
            'actions' => view('billing.checkout.partials.actions', $data)->render(),
            'modules' => view('billing.checkout.partials.modules', $data)->render(),
            'currency' => view('billing.checkout.partials.currency', $data)->render(),
            'periods' => view('billing.checkout.partials.periods', $data)->render(),
        ]]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $locale = $this->locales->apply($request, $request->input('lang'));
        $back = fn (): RedirectResponse => redirect()->route('billing.checkout', ['lang' => $locale])
            ->withInput($request->except(['cf-turnstile-response', FormToken::HONEYPOT, 'rendered_at']) + ['lang' => $locale]);

        if ($request->honeypotTripped()) {
            return redirect()->route('billing.checkout', ['lang' => $locale]);
        }

        $selection = $request->selection($this->catalog);

        if ($selection === null) {
            return $back()->withErrors(['plan' => __('billing_checkout.errors.plan_unavailable')]);
        }

        if (! $request->placing()) {
            return $back();
        }

        if (! $this->filledInTime($request) || ! $this->turnstile->passes($request->input('cf-turnstile-response'), $request->ip())) {
            return $back()->withErrors(['form' => __('billing_checkout.errors.verification_failed')]);
        }

        // Bireysel faturada vergi numarası ve dairesi kullanılmaz; formda gizli kalmış eski değerler siparişe sızmaz.
        if (! InvoiceKind::resolve($request->input('invoice_type'), $request->input('tax_id'))->usesTaxId()) {
            $request->merge(['tax_id' => null, 'tax_office' => null]);
        }

        try {
            $start = $this->checkout->submit(
                $selection,
                $request->buyer($locale),
                $request->context(),
                (string) $request->input('checkout_token'),
                $request->filled('expected_total') ? (string) $request->input('expected_total') : null,
            );
        } catch (CheckoutRejected $rejected) {
            return $back()->withErrors([$rejected->field => $rejected->translated()]);
        } catch (ExistingCustomerConflict) {
            // Adresin sahibine parola belirleme bağlantısı gider; yanıt adresten başka bilgi vermez.
            if ($this->throttle->form('forgot', $request->ip()) === null) {
                $this->recovery->request((string) $request->input('email'), $locale);
            }

            return redirect()->away($this->accounts->url('login', $locale))->with('status', __('billing_checkout.access.conflict'));
        }

        $this->payers->remember($request->session(), $start->order);

        return redirect()->away($start->redirectUrl, 303);
    }

    /**
     * Özet bloğunun ortak verisi (form sayfası ve `summary` parçası): biçimlenmiş özet, engelleyici neden ve kupon sorunu.
     *
     * @return array{summary: CheckoutSummary|null, blocker: string|null, couponProblem: string|null}
     */
    private function summaryData(CheckoutForm $form): array
    {
        $preview = $form->preview;

        return [
            'summary' => $preview?->quote === null ? null : $this->summaries->fromQuote($preview->quote, $form->locale),
            'blocker' => $preview?->blocker?->translated(),
            'couponProblem' => $preview?->couponProblem?->translated(),
        ];
    }

    /**
     * Dil değiştirici hedefleri: aynı form, seçilen dilde. Yalnız plan/dönem/para birimi seçimi taşınır; alıcı bilgisi
     * ve kupon bağlantıya yazılmaz (adres çubuğuna, günlüklere ve paylaşıma sızmasın).
     *
     * @return array<string, string>
     */
    private function languageLinks(CheckoutForm $form): array
    {
        $selection = array_filter([
            'plan' => $form->plan?->code,
            'period' => $form->period?->value,
            'currency' => $form->currency,
        ]);

        return collect(array_keys((array) config('locales.supported')))
            ->mapWithKeys(fn (string $locale): array => [$locale => route('billing.checkout', ['lang' => $locale] + $selection, false)])
            ->all();
    }

    /** Form en az `MIN_FILL_SECONDS`, en çok `MAX_FORM_AGE_SECONDS` önce gösterilmiş mi? (şifreli zaman damgası; bozuk/eksik değer güvenli tarafta ret) */
    private function filledInTime(CheckoutRequest $request): bool
    {
        try {
            $renderedAt = (int) Crypt::decryptString((string) $request->input('rendered_at'));
        } catch (DecryptException) {
            return false;
        }

        $age = now()->getTimestamp() - $renderedAt;

        return $age >= self::MIN_FILL_SECONDS && $age <= self::MAX_FORM_AGE_SECONDS;
    }
}
