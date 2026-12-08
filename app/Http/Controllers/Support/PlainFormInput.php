<?php

namespace App\Http\Controllers\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;

/** Betiksiz destek formlarının ham girdisini Livewire bileşeninin gördüğü biçime getirir. */
final class PlainFormInput
{
    /** Metin alanı: dizi ya da boş değer boş metindir; satır sonları tek karaktere iner (karakter sınırı tarayıcıyla aynı sayılır). */
    public static function text(Request $request, string $key): string
    {
        $value = $request->input($key);

        return is_string($value) ? str_replace("\r\n", "\n", $value) : '';
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    public static function texts(Request $request, array $keys): array
    {
        return array_combine($keys, array_map(fn (string $key): string => self::text($request, $key), $keys));
    }

    /** @return list<UploadedFile> */
    public static function files(Request $request, string $key): array
    {
        return array_values(Arr::wrap($request->file($key)));
    }

    /**
     * Tarayıcı dosya seçimini geri dolduramaz: reddedilen gönderimde dosya varsa yeniden seçilmesi istenir.
     *
     * @param  array<string, list<string>>  $errors
     * @return array<string, list<string>>
     */
    public static function withReattachNotice(array $errors, bool $hadFiles): array
    {
        if ($hadFiles) {
            $errors['attachments'] ??= [__('support_portal.form.errors.reattach')];
        }

        return $errors;
    }
}
