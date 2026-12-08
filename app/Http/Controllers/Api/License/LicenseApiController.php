<?php

namespace App\Http\Controllers\Api\License;

use App\Http\Controllers\Controller;
use App\Http\Resources\License\LicenseAnswerResource;
use App\Services\Licensing\Answer;
use App\Services\Licensing\AnswerSigner;
use App\Services\Licensing\CallRecord;
use App\Services\Licensing\Exceptions\LicenseApiException;
use App\Services\Licensing\RequestContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Lisans API denetleyicilerinin ortak akışı: bağlamı kur, iş mantığını çalıştır, cevabı imzala.
 *
 * İş mantığı ve imzalama TEK işlemde çalışır: imza anahtarı yoksa (503) bağlama gibi yan etkiler geri alınır
 * ve imzasız başarı cevabı asla dönmez. Beklenmeyen hatalar raporlanır, istemciye ayrıntısız 500 verilir.
 */
abstract class LicenseApiController extends Controller
{
    public function __construct(private readonly AnswerSigner $signer) {}

    /** @param  callable(RequestContext): Answer  $produce */
    protected function respond(Request $request, callable $produce): LicenseAnswerResource
    {
        $context = RequestContext::fromRequest($request);

        try {
            [$answer, $envelope] = DB::transaction(function () use ($produce, $context): array {
                $answer = $produce($context);

                return [$answer, $this->signer->sign($answer->payload, $answer->license, $context->requestId)];
            });
        } catch (LicenseApiException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            throw LicenseApiException::serverError();
        }

        // Form Request, ara katmanların gördüğü isteğin kopyasıdır; günlük kaydı için sonuç asıl isteğe bırakılır.
        CallRecord::fromAnswer($answer)->bindTo(request());

        return new LicenseAnswerResource($envelope);
    }
}
