<?php

namespace App\Support\DesignSystem;

use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;

/**
 * Form hata özetinin (`x-ui.error-summary`) tek veri kaynağı: hata torbasını sayfa sırasındaki bağlantı listesine çevirir ve
 * hatalı gönderimden sonra çizilen sayfanın başlığına dile uygun "Hata:" ön ekini ekler.
 */
final class ErrorSummary
{
    /**
     * Oturum kullanmadan yeniden çizilen hatalı formun (genel sitenin çerezsiz formları) sayfa başlığına ön ek ekletmek için
     * isteğe konan işaret. Oturumlu sayfalarda işaret gerekmez: flaşlanan hata torbası yeterlidir.
     */
    public const REQUEST_FLAG = 'ds.form_failed';

    /**
     * Hata torbasından özet satırları. Satır sırası `$fields` sırasıdır (sayfadaki alan sırası); alanı olmayan (genel) iletiler
     * listenin başında bağlantısız yazılır. Her alan için alan altında gösterilen İLK ileti kullanılır, böylece metinler aynıdır.
     * `attachments` gibi dizi alanlarında `attachments.0` hataları da aynı alana bağlanır.
     *
     * @param  array<string, string>  $fields  Hata anahtarı => alan (ya da grup) kimliği
     * @return list<array{id: string|null, message: string}>
     */
    public static function entries(MessageBag|ViewErrorBag|null $errors, array $fields): array
    {
        if ($errors === null) {
            return [];
        }

        $messages = ($errors instanceof ViewErrorBag ? $errors->getBag('default') : $errors)->getMessages();
        $linked = [];

        foreach ($fields as $key => $id) {
            $matched = array_filter(
                array_keys($messages),
                fn (int|string $name): bool => (string) $name === $key || Str::startsWith((string) $name, $key.'.'),
            );

            if ($matched === []) {
                continue;
            }

            // Alanın kendi hatası, dizi öğesi hatalarından önce gelir (alan altında gösterilen sıra ile aynı).
            $first = in_array($key, $matched, true) ? $key : reset($matched);
            $linked[] = ['id' => $id, 'message' => (string) $messages[$first][0]];
            $messages = array_diff_key($messages, array_flip($matched));
        }

        $general = array_map(fn (array $list): array => ['id' => null, 'message' => (string) $list[0]], array_values($messages));

        return [...$general, ...$linked];
    }

    /** Bu istekte çizilen sayfa hatalı bir gönderimin yanıtı mı? */
    public static function requestFailed(Request $request): bool
    {
        if ($request->attributes->get(self::REQUEST_FLAG) === true) {
            return true;
        }

        if (! $request->hasSession()) {
            return false;
        }

        $errors = $request->session()->get('errors');

        return $errors instanceof ViewErrorBag && $errors->any();
    }

    /** Sayfa başlığının hata ön ekli hali ("Hata: İletişim"). */
    public static function pageTitle(string $title, string $locale): string
    {
        return __('ds_primitives.error_prefix', [], $locale).' '.$title;
    }
}
