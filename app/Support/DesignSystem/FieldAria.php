<?php

namespace App\Support\DesignSystem;

use Illuminate\View\ComponentAttributeBag;
use LogicException;

/**
 * Form alanı erişilebilirlik bağlarının tek üreticisi: `x-ui.field` yardım/hata satırlarına kimlik verir,
 * `x-ui.input`, `x-ui.select`, `x-ui.textarea` ve `x-ui.choice` aynı kimliklerle `aria-describedby` / `aria-invalid` üretir.
 *
 * Kimlik soneklerinin tek yeri burasıdır; sonekler değişirse alan ve denetimler birlikte değişir, ayrışmaz.
 */
final class FieldAria
{
    /** Yardım metni satırının kimliği. */
    public static function helpId(string $for): string
    {
        return $for.'-help';
    }

    /** Hata satırının kimliği. */
    public static function errorId(string $for): string
    {
        return $for.'-error';
    }

    /**
     * Geliştirmede alan bağı denetimi: `for` verilmiş ama içeriğinde o kimliği taşıyan denetim yoksa etiket, yardım ve hata metni
     * denetime bağlanmaz (WCAG 1.3.1 / 3.3.1 / 3.3.2); sessiz kalmaz, raporlanır. Üretimde çalışmaz.
     */
    public static function assertControl(mixed $for, string $content): void
    {
        if (app()->isProduction() || ! filled($for) || str_contains($content, 'id="'.$for.'"')) {
            return;
        }

        report(new LogicException("x-ui.field for=\"{$for}\": içinde id=\"{$for}\" taşıyan bir denetim yok; etiket ve yardım/hata bağı kurulamaz."));
    }

    /**
     * Alan "zorunlu" ise denetimin kendisi de `required` taşır: etiketteki yıldız yalnız görseldir, zorunluluğu ekran okuyucuya
     * denetimin niteliği bildirir. Yalnız alanın kendi denetimi (kimlik eşleşir) için geçerlidir.
     */
    public static function required(ComponentAttributeBag $attributes, mixed $for, bool $fieldRequired): ?bool
    {
        return $fieldRequired && filled($for) && $attributes->get('id') === $for ? true : null;
    }

    /**
     * Denetimin erişilebilirlik nitelikleri. Denetim, çevreleyen alanın (`for`) kimliğini taşıyorsa alanın yardım/hata satırları
     * `aria-describedby`'a eklenir ve hata varken `aria-invalid` açılır. Çağıranın verdiği `aria-describedby` korunur.
     *
     * @param  mixed  $for  Alanın `for` değeri (denetim kimliği); boşsa alan bağı yoktur
     * @param  mixed  $help  Alanın yardım metni
     * @param  mixed  $error  Alanın hata metni
     * @param  bool  $invalid  Hata durumunun elle açılması
     * @return array{aria-invalid: ?string, aria-describedby: ?string}
     */
    public static function attributes(ComponentAttributeBag $attributes, mixed $for, mixed $help, mixed $error, bool $invalid = false): array
    {
        $inField = filled($for) && $attributes->get('id') === $for;

        $describedBy = trim(implode(' ', array_filter([
            $attributes->get('aria-describedby'),
            $inField && filled($help) ? self::helpId($for) : null,
            $inField && filled($error) ? self::errorId($for) : null,
        ])));

        return [
            'aria-invalid' => $invalid || ($inField && filled($error)) ? 'true' : null,
            'aria-describedby' => $describedBy !== '' ? $describedBy : null,
        ];
    }
}
