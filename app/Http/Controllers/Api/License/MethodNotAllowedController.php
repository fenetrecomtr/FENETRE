<?php

namespace App\Http\Controllers\Api\License;

use App\Http\Controllers\Controller;
use App\Services\Licensing\Exceptions\LicenseApiException;

/** Lisans uçlarına POST dışı yöntemle gelen istekler için ayrıntısız 405 cevabı. */
final class MethodNotAllowedController extends Controller
{
    public function __invoke(): never
    {
        throw LicenseApiException::methodNotAllowed('POST');
    }
}
