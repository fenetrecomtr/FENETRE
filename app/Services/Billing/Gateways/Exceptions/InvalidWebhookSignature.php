<?php

namespace App\Services\Billing\Gateways\Exceptions;

use RuntimeException;

/** Webhook imzası yok, geçersiz veya zaman penceresi dışında. */
class InvalidWebhookSignature extends RuntimeException {}
