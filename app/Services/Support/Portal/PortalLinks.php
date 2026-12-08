<?php

namespace App\Services\Support\Portal;

use App\Models\Support\Ticket;
use App\Support\Ops\ConfiguredUrl;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * E-postalara ve sayfalara giren portal bağlantılarının tek üretim noktası (marka/alan adı koda yazılmaz). Jeton taşıyan
 * (e-postayla giden) adreslerin kökü yapılandırılmış temel adrestir (`ConfiguredUrl`).
 */
class PortalLinks
{
    public function ticket(Ticket $ticket, string $rawToken): string
    {
        return ConfiguredUrl::make(fn (): string => route('support.portal.ticket', ['ticketRef' => $ticket->public_id, 'token' => $rawToken]));
    }

    public function lookup(string $rawToken): string
    {
        return ConfiguredUrl::make(fn (): string => route('support.portal.tickets', ['token' => $rawToken]));
    }

    public function csat(string $rawToken): string
    {
        return ConfiguredUrl::make(fn (): string => route('support.portal.csat', ['token' => $rawToken]));
    }

    /** Ek bağlantısı jeton taşımaz: kimlik, talep sayfasında kurulan oturum çerezidir. */
    public function attachment(Media $media): string
    {
        return route('support.portal.attachment', ['media' => $media->uuid]);
    }

    public function received(Ticket $ticket): string
    {
        return route('support.portal.received', ['ref' => $ticket->public_id]);
    }
}
