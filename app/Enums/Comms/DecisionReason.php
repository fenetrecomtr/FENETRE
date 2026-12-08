<?php

namespace App\Enums\Comms;

/** Bir kanalın neden açıldığı ya da kapandığı; karar günlüğünde ve testlerde gerekçe olarak görünür. */
enum DecisionReason: string
{
    case Allowed = 'allowed';
    case Forced = 'forced_critical';
    case RuleDisabled = 'rule_disabled';
    case UserDisabled = 'user_disabled';
    case PermissionMissing = 'permission_missing';
    case NoAddress = 'no_address';
    case Suppressed = 'suppressed';
    case Unsubscribed = 'unsubscribed';
    case Digested = 'digested';
    case OptInMissing = 'opt_in_missing';
    case InactiveRecipient = 'inactive_recipient';
    case TemplateInactive = 'template_inactive';
    case ChannelUnsupported = 'channel_unsupported';

    public function label(): string
    {
        return __('comms.decision_reasons.'.$this->value);
    }
}
