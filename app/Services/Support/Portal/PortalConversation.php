<?php

namespace App\Services\Support\Portal;

use App\Enums\Support\MessageDirection;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Services\Support\Portal\Data\PortalMessageView;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Bir talebin müşteriye açık yazışması. Yalnız müşteriye görünen iletiler (`kind = reply`) girer; ajan adı
 * `AgentNamePresenter` ayarına uyar, anonimleştirilmiş iletinin metni ve ekleri hiçbir zaman gösterilmez.
 */
class PortalConversation
{
    public function __construct(
        private readonly AgentNamePresenter $names,
        private readonly PortalLinks $links,
    ) {}

    /**
     * @param  (callable(Media): string)|null  $attachmentUrl  Ek adresi üreticisi; verilmezse genel destek portalının adresi (çerez jetonlu)
     * @return list<PortalMessageView> Eskiden yeniye.
     */
    public function for(Ticket $ticket, ?callable $attachmentUrl = null): array
    {
        return $ticket->publicMessages()
            ->with('media')
            ->get()
            ->map(fn (SupportMessage $message): PortalMessageView => $this->view($message, $attachmentUrl ?? $this->links->attachment(...)))
            ->values()
            ->all();
    }

    /** @param  callable(Media): string  $attachmentUrl */
    private function view(SupportMessage $message, callable $attachmentUrl): PortalMessageView
    {
        $fromTeam = $message->direction === MessageDirection::Outbound;
        $redacted = $message->redacted_at !== null;
        $at = $message->created_at;

        return new PortalMessageView(
            id: $message->getKey(),
            author: $fromTeam ? $this->names->display($message) : __('site_support_status.support.ticket.conversation.you'),
            fromTeam: $fromTeam,
            iso: PortalDate::iso($at),
            time: PortalDate::label($at),
            body: $redacted ? null : $message->body_text,
            redacted: $redacted,
            attachments: $redacted ? [] : $message->getMedia('attachments')->map(fn (Media $media): array => [
                'name' => $media->file_name,
                'size' => $media->human_readable_size,
                'url' => $attachmentUrl($media),
            ])->all(),
        );
    }
}
