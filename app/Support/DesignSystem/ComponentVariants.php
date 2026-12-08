<?php

namespace App\Support\DesignSystem;

use LogicException;

/**
 * Bileşen varyant ve boyut sözleşmesi (shadcn `cva` karşılığı): bir bileşenin izinli değerleri ve varsayılanı tek yerde durur.
 *
 * Boş değer (null / '') varsayılandır. Listede olmayan değer bir hatadır ve ortama göre ele alınır: testte istisna fırlatılır
 * (yazım hatası test takımında görünür), diğer geliştirme ortamlarında raporlanır, üretimde sessizce varsayılana düşülür
 * (ziyaretçinin sayfası bozulmaz).
 */
final class ComponentVariants
{
    /**
     * @param  string  $component  Hata iletisinde görünen ad (`x-ui.badge`)
     * @param  list<string>  $variants  İzinli görsel varyantlar; ilki varsayılandır
     * @param  list<string>  $sizes  İzinli boyutlar; boyutu olmayan bileşende boş
     * @param  string|null  $defaultSize  Verilmezse `md` (listede varsa), yoksa ilk boyut
     */
    public function __construct(
        public readonly string $component,
        public readonly array $variants,
        public readonly array $sizes = [],
        public readonly ?string $defaultSize = null,
    ) {
        if ($defaultSize !== null && ! in_array($defaultSize, $sizes, true)) {
            throw new LogicException("{$component}: default size \"{$defaultSize}\" is not in the size list.");
        }
    }

    /** Varyantı doğrular. */
    public function variant(?string $value): string
    {
        return self::pick($this->component, 'variant', $value, $this->variants, $this->variants[0] ?? throw new LogicException("{$this->component}: no variants are defined."));
    }

    /** Boyutu doğrular. */
    public function size(?string $value): string
    {
        $default = $this->defaultSize
            ?? (in_array('md', $this->sizes, true) ? 'md' : ($this->sizes[0] ?? throw new LogicException("{$this->component}: the component has no sizes.")));

        return self::pick($this->component, 'size', $value, $this->sizes, $default);
    }

    /**
     * Tek bir seçenek ekseninin (varyant, boyut, ton, yerleşim ...) ortak doğrulaması.
     *
     * @param  list<string>  $allowed
     */
    public static function pick(string $component, string $axis, ?string $value, array $allowed, string $default): string
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if (in_array($value, $allowed, true)) {
            return $value;
        }

        $error = UnknownComponentValue::make($component, $axis, $value, $allowed);

        if (app()->runningUnitTests() && ! app()->isProduction()) {
            throw $error;
        }

        if (! app()->isProduction()) {
            report($error);
        }

        return $default;
    }
}
