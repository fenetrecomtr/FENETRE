<?php

namespace App\Services\Comms;

/** Şablondan üretilmiş, gönderime hazır içerik (değişkenler yerleştirilmiş, kanala göre biçimlenmiş). */
final readonly class RenderedMessage
{
    public function __construct(
        public string $locale,
        /** E-posta konusu / panel bildirimi başlığı; SMS'te boş. */
        public ?string $subject,
        /** Gönderilecek düz metin: SMS metni, panel bildirimi gövdesi veya e-postanın düz metin sürümü (selamlama + alt bilgi dahil). */
        public string $text,
        /** Yalnız şablon gövdesi (selamlama ve alt bilgi olmadan, işaretlemesiz). */
        public string $body,
        /** Yalnız e-posta: temizlenmiş HTML sayfa (düzen dahil). */
        public ?string $html,
        public ?string $actionLabel,
        public ?string $actionUrl,
        public ?int $templateId,
        public ?int $templateVersion,
        public ?int $smsSegments = null,
        public ?string $smsEncoding = null,
    ) {}
}
