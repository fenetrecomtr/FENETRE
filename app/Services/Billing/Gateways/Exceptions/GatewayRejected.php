<?php

namespace App\Services\Billing\Gateways\Exceptions;

use RuntimeException;

/** Sağlayıcı isteği kalıcı olarak reddetti; aynı istek yeniden denenmemelidir. */
class GatewayRejected extends RuntimeException {}
