<?php

namespace App\Services\Support\Portal\Forms;

use Illuminate\Http\Request;

/**
 * Betiksiz POST sonucunun yönlendirme sonrasındaki forma tek seferlik taşınması: yazılanlar, hatalar ve başarı. Ortak oturum
 * hata torbası (`errors`) kullanılmaz; aynı sayfadaki diğer Livewire formu onu devralırdı.
 */
final class PlainFormResult
{
    public const TICKET = 'ticket';

    public const LOOKUP = 'lookup';

    private const PREFIX = 'support_plain_form_';

    /** Yanıt formunun anahtarı talebe özeldir. */
    public static function replyKey(int $ticketId): string
    {
        return 'reply_'.$ticketId;
    }

    /**
     * @param  array<string, mixed>  $values  Bileşen özelliği => değer
     * @param  array<string, list<string>>  $errors
     */
    public static function flash(Request $request, string $form, array $values = [], array $errors = [], bool $sent = false): void
    {
        $request->session()->flash(self::PREFIX.$form, ['values' => $values, 'errors' => $errors, 'sent' => $sent]);
    }

    /** @return array{values: array<string, mixed>, errors: array<string, list<string>>, sent: bool}|null */
    public static function take(string $form): ?array
    {
        return session()->pull(self::PREFIX.$form);
    }

    /** Bu istekte çizilecek sayfaya hatalı bir gönderim mi taşınıyor? (Sayfa başlığının hata ön eki için.) */
    public static function carriesErrors(Request $request): bool
    {
        if (! $request->hasSession()) {
            return false;
        }

        foreach ($request->session()->all() as $key => $result) {
            if (str_starts_with((string) $key, self::PREFIX) && ($result['errors'] ?? []) !== []) {
                return true;
            }
        }

        return false;
    }
}
