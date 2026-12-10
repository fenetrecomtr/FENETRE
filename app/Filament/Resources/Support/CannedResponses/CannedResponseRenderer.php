<?php

namespace App\Filament\Resources\Support\CannedResponses;

use App\Models\Support\CannedResponse;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Support\Panel\Brand;

/**
 * Hazır yanıtın yer tutucularını talep bilgisiyle doldurur.
 *
 * Yalnız beyaz listedeki yer tutucular (`{{requester_name}}` ...) işlenir; bilinmeyenler olduğu gibi kalır.
 * Tek geçişle değiştirildiği için bir değerin içindeki `{{ }}` ifadesi yeniden yorumlanmaz.
 */
final class CannedResponseRenderer
{
    /** Hazır yanıt formunda yardım olarak da gösterilen izinli yer tutucular. */
    public const PLACEHOLDERS = ['requester_name', 'ticket_no', 'subject', 'agent_name', 'brand_name'];

    /** Yanıtı istekçinin dilinde (yoksa varsayılan dilde) düz metin olarak döndürür. */
    public static function render(CannedResponse $response, Ticket $ticket, User $agent): string
    {
        $locale = $ticket->requester_locale ?? config('locales.default');
        $body = $response->getTranslation('body', $locale, useFallbackLocale: true);

        return self::fill($body, [
            'requester_name' => $ticket->requester_name,
            'ticket_no' => $ticket->ticket_no,
            'subject' => $ticket->subject,
            'agent_name' => $agent->name,
            'brand_name' => Brand::name(),
        ]);
    }

    /**
     * Örnek veriyle önizleme (hazır yanıt formu).
     */
    public static function preview(string $body): string
    {
        return self::fill($body, [
            'requester_name' => __('support_panel.canned.sample.requester_name'),
            'ticket_no' => config('support.ticket_prefix').'-'.now()->year.'-000123',
            'subject' => __('support_panel.canned.sample.subject'),
            'agent_name' => __('support_panel.canned.sample.agent_name'),
            'brand_name' => Brand::name(),
        ]);
    }

    /** @param  array<string, string>  $values */
    private static function fill(string $body, array $values): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([a-z_]+)\s*\}\}/',
            fn (array $match): string => $values[$match[1]] ?? $match[0],
            $body,
        );
    }
}
