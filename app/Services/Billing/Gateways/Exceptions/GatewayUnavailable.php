<?php

namespace App\Services\Billing\Gateways\Exceptions;

use RuntimeException;

/** Sağlayıcıya ulaşılamadı veya geçici hata oluştu; işlem sonradan yeniden denenebilir. */
class GatewayUnavailable extends RuntimeException {}
