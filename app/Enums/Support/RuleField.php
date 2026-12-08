<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** Atama kuralı koşullarında kullanılabilen alanlar (beyaz liste). */
enum RuleField: string implements HasLabel
{
    case Subject = 'subject';
    case Body = 'body';
    case RequesterEmail = 'requester_email';
    case RequesterDomain = 'requester_domain';
    case Channel = 'channel';
    case Priority = 'priority';
    case Type = 'type';
    case CategoryId = 'category_id';
    case QueueId = 'queue_id';
    case CustomerId = 'customer_id';
    case HasCustomer = 'has_customer';
    case PlanId = 'plan_id';
    case LicenseStatus = 'license_status';
    case HourOfDay = 'hour_of_day';
    case Language = 'language';

    /** Karşılaştırma yalnız metin alanlarında anlamlı olan işleçler (`contains` vb.) için: alan metin mi? */
    public function isText(): bool
    {
        return in_array($this, [self::Subject, self::Body, self::RequesterEmail, self::RequesterDomain], true);
    }

    public function getLabel(): string
    {
        return __('support.rule_field.'.$this->value);
    }
}
