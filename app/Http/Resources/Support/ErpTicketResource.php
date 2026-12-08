<?php

namespace App\Http\Resources\Support;

use App\Models\Support\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * ERP'ye dönen talep özeti. Yalnız müşterinin bilmesi gereken alanlar: iç not, atanan, kuyruk, SLA, spam ve
 * müşteri bağı gibi iç alanlar ASLA yer almaz.
 *
 * @mixin Ticket
 */
class ErpTicketResource extends JsonResource
{
    public static $wrap = 'ticket';

    /** Müşteri takip sayfası bağlantısı; yalnız talep açılırken üretilir (diğer yanıtlarda null). */
    private ?string $statusUrl = null;

    public function statusUrl(?string $url): static
    {
        $this->statusUrl = $url;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'public_id' => $this->public_id,
            'ticket_no' => $this->ticket_no,
            'subject' => $this->subject,
            'status' => $this->status->value,
            'updated_at' => ($this->last_activity_at ?? $this->updated_at)?->toIso8601String(),
            'status_url' => $this->statusUrl,
        ];
    }
}
