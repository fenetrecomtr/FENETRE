<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** Atama kuralı karşılaştırma işleçleri. Düzenli ifade bilerek yoktur (ReDoS riski). */
enum RuleOperator: string implements HasLabel
{
    case Equals = 'equals';
    case NotEquals = 'not_equals';
    case Contains = 'contains';
    case NotContains = 'not_contains';
    case StartsWith = 'starts_with';
    case EndsWith = 'ends_with';
    case In = 'in';
    case NotIn = 'not_in';
    case MatchesDomain = 'matches_domain';
    case IsEmpty = 'is_empty';
    case IsNotEmpty = 'is_not_empty';

    /** İşleç bir karşılaştırma değeri gerektirir mi? */
    public function needsValue(): bool
    {
        return $this !== self::IsEmpty && $this !== self::IsNotEmpty;
    }

    /** İşleç değer olarak liste mi bekler? */
    public function needsList(): bool
    {
        return $this === self::In || $this === self::NotIn;
    }

    public function getLabel(): string
    {
        return __('support.rule_operator.'.$this->value);
    }
}
