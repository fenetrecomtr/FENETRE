<?php

namespace App\Services\Support\Portal;

use App\Enums\Support\MessageDirection;
use App\Enums\Support\MessageKind;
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
        return array_values($ticket->publicMessages()
            ->with('media')
            ->get()
            ->map(fn (SupportMessage $message): PortalMessageView => $this->view($message, $attachmentUrl ?? $this->links->attachment(...)))
            ->all());
    }

    /**
     * Müşteriye açık bir iletinin eki: ek, yalnız iç not olmayan ve gizlilik için kaldırılmamış (`redacted_at` boş) bir
     * yanıta aitse döner; bağlı ileti `model` ilişkisinde yüklüdür. Eşleşme yoksa null (çağıran 404 verir).
     */
    public function publicAttachment(string $uuid): ?Media
    {
        $file = Media::query()->where('uuid', $uuid)->where('model_type', (new SupportMessage)->getMorphClass())->first();
        $message = $file === null ? null : SupportMessage::query()
            ->where('kind', MessageKind::Reply->value)->whereNull('redacted_at')->find($file->model_id);

        return $file !== null && $message !== null ? $file->setRelation('model', $message) : null;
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
            attachments: $redacted ? [] : array_values($message->getMedia('attachments')->map(fn (Media $media): array => [
                'name' => $media->file_name,
                'size' => $media->human_readable_size,
                'url' => $attachmentUrl($media),
            ])->all()),
        );
    }
}
