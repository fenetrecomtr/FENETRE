<?php

namespace App\Services\Support\Portal;

use App\Enums\Support\TicketStatus;

/**
 * Talep durumunun müşteriye gösterilen biçimi. Dahili durum sözlüğü (askıda, birleştirildi...) müşteriye aynen
 * açılmaz: ad, rozet rengi ve ikon burada tek yerde eşlenir; renk tek başına anlatmaz (ikon + metin birlikte gelir).
 */
final class PortalTicketStatus
{
    /** @return array{label: string, variant: string, icon: string} */
    public static function describe(TicketStatus $status): array
    {
        return [
            'label' => __('site_support_status.support.ticket.status.'.$status->value),
            'variant' => match ($status) {
                TicketStatus::New, TicketStatus::Open => 'info',
                TicketStatus::Pending => 'warning',
                TicketStatus::Resolved => 'success',
                TicketStatus::OnHold, TicketStatus::Closed, TicketStatus::Merged => 'secondary',
            },
            'icon' => match ($status) {
                TicketStatus::New => 'inbox-arrow-down',
                TicketStatus::Open => 'arrow-path',
                TicketStatus::Pending => 'chat-bubble-left-ellipsis',
                TicketStatus::OnHold => 'pause-circle',
                TicketStatus::Resolved => 'check-circle',
                TicketStatus::Closed, TicketStatus::Merged => 'lock-closed',
            },
        ];
    }
}
