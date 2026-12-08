<?php

namespace App\Enums\Monitoring;

use Filament\Support\Contracts\HasLabel;

/** Başarısız denetimin nedeni. */
enum ProbeFailure: string implements HasLabel
{
    case Dns = 'dns';
    case Connect = 'connect';
    case Timeout = 'timeout';
    case Tls = 'tls';
    case HttpStatus = 'http_status';
    case Keyword = 'keyword';
    case Redirect = 'redirect';
    case BlockedTarget = 'blocked_target';
    case BodyTooLarge = 'body_too_large';
    case Unknown = 'unknown';

    public function getLabel(): string
    {
        return __('monitoring.failure_codes.'.$this->value);
    }

    /** Bu hatayı açıklayan birincil durum nedeni. */
    public function stateReason(): StateReason
    {
        return match ($this) {
            self::Dns => StateReason::DnsFailed,
            self::Connect, self::Unknown => StateReason::ConnectionFailed,
            self::Timeout => StateReason::Timeout,
            self::Tls => StateReason::TlsError,
            self::HttpStatus, self::BodyTooLarge => StateReason::HttpError,
            self::Keyword => StateReason::KeywordMissing,
            self::Redirect => StateReason::RedirectBlocked,
            self::BlockedTarget => StateReason::BlockedTarget,
        };
    }
}
