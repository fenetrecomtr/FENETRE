<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Sağlayıcı olaylarının sağlayıcıdan bağımsız, normalleştirilmiş türü. */
enum GatewayEventType: string implements HasLabel
{
    use HasLangLabel;

    case PaymentSucceeded = 'payment.succeeded';
    case PaymentFailed = 'payment.failed';
    case PaymentRequiresAction = 'payment.requires_action';
    case PaymentCancelled = 'payment.cancelled';
    case RefundSucceeded = 'refund.succeeded';
    case RefundFailed = 'refund.failed';
    case DisputeOpened = 'dispute.opened';
    case DisputeUpdated = 'dispute.updated';
    case DisputeClosed = 'dispute.closed';
    case PaymentMethodUpdated = 'payment_method.updated';
}
