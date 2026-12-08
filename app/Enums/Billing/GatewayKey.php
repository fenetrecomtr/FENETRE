<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Ödeme sağlayıcısı anahtarı. */
enum GatewayKey: string implements HasLabel
{
    use HasLangLabel;

    case Iyzico = 'iyzico';
    case Stripe = 'stripe';
    case Fake = 'fake';
}
