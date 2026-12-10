<?php

namespace App\Http\Controllers\Api\License;

use App\Http\Controllers\Controller;
use App\Services\Licensing\Exceptions\LicenseApiException;

/** Lisans önekinin altındaki tanımsız uçlar için sözleşme biçiminde (`{error:{code:not_found}}`) ayrıntısız 404 cevabı. */
final class UnknownEndpointController extends Controller
{
    public function __invoke(): never
    {
        throw LicenseApiException::notFound();
    }
}
