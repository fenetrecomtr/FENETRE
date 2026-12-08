<?php

namespace App\Services\Support\Portal;

use App\Models\Support\SupportMessage;
use App\Services\Support\Inbound\AttachmentGuard;
use App\Services\Support\Inbound\AttachmentVerdict;
use App\Services\Support\Inbound\InboundAttachment;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * Portaldan yüklenen dosyaları iletiye ekler. Denetim e-posta hattıyla ortaktır (`AttachmentGuard`): uzantı beyaz
 * listesi, çift uzantı, içerik türü uyumu, boyut ve tarayıcı kancası. Reddedilen dosyanın içeriği diske yazılmaz.
 */
class PortalAttachmentStore
{
    public function __construct(
        private readonly AttachmentGuard $guard,
        private readonly PortalConfig $config,
    ) {}

    /**
     * Dosyaların her biri için kabul/ret kararı verir; kabul edilenleri özel diske yazar.
     *
     * @param  list<UploadedFile>  $files
     * @return list<array{name: string, reason: string}> Reddedilenler (neden kodu `support_inbound.attachment_reasons.*`)
     */
    public function store(SupportMessage $message, array $files): array
    {
        $rejected = [];
        $accepted = 0;
        $total = 0;
        $totalLimit = (int) config('support.inbound.attachments.max_total_bytes');

        foreach ($files as $file) {
            $name = $this->guard->safeName($file->getClientOriginalName());
            $content = (string) $file->get();
            $verdict = match (true) {
                $accepted >= $this->config->maxAttachments() => AttachmentVerdict::rejected('too_many'),
                $total + strlen($content) > $totalLimit => AttachmentVerdict::rejected('total_too_large'),
                default => $this->guard->inspect(new InboundAttachment($name, $content), $name),
            };

            if (! $verdict->isAccepted()) {
                $rejected[] = ['name' => $name, 'reason' => (string) $verdict->rejection];

                continue;
            }

            try {
                $message->addMediaFromString($content)
                    ->usingFileName($name)
                    ->usingName(pathinfo($name, PATHINFO_FILENAME))
                    ->toMediaCollection('attachments');
                $accepted++;
                $total += strlen($content);
            } catch (Throwable $exception) {
                report($exception);
                $rejected[] = ['name' => $name, 'reason' => 'storage_failed'];
            }
        }

        return $rejected;
    }
}
