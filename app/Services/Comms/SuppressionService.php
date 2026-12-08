<?php

namespace App\Services\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationCategory;
use App\Enums\Comms\SuppressionReason;
use App\Models\Comms\Suppression;
use Illuminate\Support\Carbon;

/**
 * Bastırma listesi: gönderim öncesi denetim ve kayıt yönetimi.
 * Kural: işlemsel iletileri (güvenlik, hesap, faturalama) yalnız teslim edilemezlik nedenleri engeller;
 * alıcının abonelikten çıkması bunları durdurmaz. Kapatılabilir kategorileri her neden durdurur.
 */
class SuppressionService
{
    public function isSuppressed(MessageChannel $channel, string $address, NotificationCategory $category): bool
    {
        return Suppression::query()
            ->effective()
            ->where('channel', $channel->value)
            ->where('address_hash', Address::hash($channel, $address))
            ->get()
            ->contains(fn (Suppression $row): bool => ! $category->isTransactional() || $row->reason->blocksTransactional());
    }

    /** Adresi listeye alır; aynı neden daha önce kaldırılmışsa yeniden etkinleştirir. */
    public function suppress(
        MessageChannel $channel,
        string $address,
        SuppressionReason $reason,
        ?int $sourceMessageId = null,
        ?string $note = null,
        ?int $userId = null,
        ?Carbon $expiresAt = null,
    ): Suppression {
        $hash = Address::hash($channel, $address);

        $suppression = Suppression::query()->firstOrNew([
            'channel' => $channel->value,
            'address_hash' => $hash,
            'reason' => $reason->value,
        ]);

        $suppression->fill([
            'address_encrypted' => Address::normalize($channel, $address),
            'source_message_id' => $sourceMessageId ?? $suppression->source_message_id,
            'note' => $note ?? $suppression->note,
            'created_by' => $suppression->created_by ?? $userId,
            'expires_at' => $expiresAt,
            'lifted_at' => null,
            'lifted_by' => null,
        ])->save();

        return $suppression;
    }

    /** Kaydı kaldırır (silmez): `lifted_at` dolar, iz kalır. */
    public function lift(Suppression $suppression, ?int $userId = null): Suppression
    {
        $suppression->forceFill(['lifted_at' => now(), 'lifted_by' => $userId])->save();

        return $suppression;
    }
}
