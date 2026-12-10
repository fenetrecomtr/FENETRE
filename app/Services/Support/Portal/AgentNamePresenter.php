<?php

namespace App\Services\Support\Portal;

use App\Enums\Support\MessageDirection;
use App\Models\Support\SupportMessage;

/**
 * Müşteriye (portal ve e-posta) görünen ad. Ajanın tam adı kişisel veridir; gösterim biçimi
 * `support.agent_name_display` ile seçilir: `first_name` (varsayılan), `full` veya `team` ("destek ekibi").
 * Müşterinin kendi iletilerinde ad olduğu gibi kalır. ERP ucu ajan kimliğini hiçbir kipte göndermez.
 */
class AgentNamePresenter
{
    public function display(SupportMessage $message): string
    {
        if ($message->direction !== MessageDirection::Outbound) {
            return $message->author_name;
        }

        return match (config('support.agent_name_display')) {
            'full' => $message->author_name,
            'team' => __('support_portal.ticket.team_name'),
            default => $this->firstName($message->author_name),
        };
    }

    private function firstName(string $name): string
    {
        $first = trim((preg_split('/\s+/u', trim($name)) ?: [''])[0]);

        return $first !== '' ? $first : __('support_portal.ticket.team_name');
    }
}
