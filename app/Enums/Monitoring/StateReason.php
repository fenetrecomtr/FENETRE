<?php

namespace App\Enums\Monitoring;

use Filament\Support\Contracts\HasLabel;

/** Görünen durumun tek birincil nedeni (kısa kod; metinleri `monitoring.reasons` çeviri anahtarlarındadır). */
enum StateReason: string implements HasLabel
{
    case Healthy = 'healthy';
    case SlowResponse = 'slow_response';
    case IntermittentFailures = 'intermittent_failures';
    case TlsExpiring = 'tls_expiring';
    case ConnectionFailed = 'connection_failed';
    case DnsFailed = 'dns_failed';
    case Timeout = 'timeout';
    case TlsError = 'tls_error';
    case HttpError = 'http_error';
    case KeywordMissing = 'keyword_missing';
    case RedirectBlocked = 'redirect_blocked';
    case BlockedTarget = 'blocked_target';
    case ClientReportedFailure = 'client_reported_failure';
    case NoSignal = 'no_signal';
    case LostContact = 'lost_contact';
    case Flapping = 'flapping';
    case ProbeBlockedSuspected = 'probe_blocked_suspected';
    case Maintenance = 'maintenance';
    case Paused = 'paused';
    case AwaitingFirstCheck = 'awaiting_first_check';
    case EngineStopped = 'engine_stopped';

    public function getLabel(): string
    {
        return __('monitoring.reasons.'.$this->value);
    }
}
