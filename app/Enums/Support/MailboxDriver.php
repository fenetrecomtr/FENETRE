<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** Gelen posta kutusu sürücüsü. */
enum MailboxDriver: string implements HasLabel
{
    case Webhook = 'webhook';
    case Imap = 'imap';

    public function getLabel(): string
    {
        return __('support.mailbox_driver.'.$this->value);
    }
}
