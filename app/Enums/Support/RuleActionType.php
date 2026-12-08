<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** Atama kuralı eylemleri (beyaz liste; kural kod yürütmez). */
enum RuleActionType: string implements HasLabel
{
    case SetQueue = 'set_queue';
    case SetPriority = 'set_priority';
    case SetCategory = 'set_category';
    case SetType = 'set_type';
    case AddTags = 'add_tags';
    case AssignUser = 'assign_user';
    case AssignViaQueue = 'assign_via_queue';
    case AddFollower = 'add_follower';
    case SetStatus = 'set_status';
    case MarkSpam = 'mark_spam';
    case SendAcknowledgement = 'send_acknowledgement';
    case AddNote = 'add_note';

    public function getLabel(): string
    {
        return __('support.rule_action.'.$this->value);
    }
}
