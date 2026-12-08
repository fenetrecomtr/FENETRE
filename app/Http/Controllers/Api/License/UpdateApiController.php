<?php

namespace App\Http\Controllers\Api\License;

use App\Http\Resources\License\LicenseAnswerResource;
use App\Services\Licensing\CallRecord;
use App\Services\Licensing\Release\UpdateResult;
use App\Services\Licensing\RequestContext;
use Illuminate\Http\Request;

/**
 * Güncelleme uçlarının ortak akışı: `LicenseApiController` akışına ek olarak, sunulan sürümü istek günlüğüne
 * (`license_check_logs.release_id`) bağlar; böylece hangi lisansa hangi sürümün sunulduğu izlenebilir.
 */
abstract class UpdateApiController extends LicenseApiController
{
    /** @param  callable(RequestContext): UpdateResult  $produce */
    protected function respondWithRelease(Request $request, callable $produce): LicenseAnswerResource
    {
        $result = null;

        $resource = $this->respond($request, function (RequestContext $context) use ($produce, &$result) {
            $result = $produce($context);

            return $result->answer;
        });

        if ($result?->release !== null) {
            $answer = $result->answer;

            (new CallRecord($answer->outcome, $answer->license?->getKey(), $answer->activation?->getKey(), $result->release->getKey()))
                ->bindTo(request());
        }

        return $resource;
    }
}
