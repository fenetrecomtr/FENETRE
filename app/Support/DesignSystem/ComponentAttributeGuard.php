<?php

namespace App\Support\DesignSystem;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;

/**
 * Bileşen çağrısındaki nitelik yazım hatalarını yakalar (`<x-ui.button varient="outline">`): Blade anonim bileşende bilinmeyen
 * niteliği sessizce HTML'e aktarır, görsel bozulur ama hata görünmez. Denetim manifestten beslenir ve bileşen görünümü
 * oluşturulurken (`components.ui.*` görünüm düzenleyicisi) çalışır.
 *
 * Yalnız yazım hatası denetlenir: niteliğin adı sözleşmedeki bir özelliğe bir iki harf uzaklıktaysa ve kendisi özellik değilse
 * hatadır. Gerçek HTML nitelikleri (`autocomplete`, `maxlength`, `data-*`, `aria-*`) özelliğe benzemedikleri için geçer.
 * Ortama göre davranış `ComponentVariants` ile aynıdır: testte istisna, geliştirmede rapor, üretimde hiç çalışmaz
 * (ziyaretçinin sayfası bozulmaz, üretimde ek maliyet de yoktur).
 */
final class ComponentAttributeGuard
{
    /** Yazım hatası sayılacak en büyük düzenleme uzaklığı (Levenshtein); kısa adlarda `SHORT_NAME_DISTANCE` uygulanır. */
    private const MAX_DISTANCE = 2;

    /** Bu uzunluk ve altındaki adlarda izinli uzaklık 1'dir: iki harf farkla başka bir kısa sözcüğe dönüşmek yazım hatası değildir. */
    private const SHORT_NAME_LENGTH = 5;

    private const SHORT_NAME_DISTANCE = 1;

    /** Geçerli genel HTML nitelikleri: bir özelliğe benzeseler de yazım hatası sayılmazlar. */
    private const HTML_ATTRIBUTES = ['role', 'type', 'title', 'name', 'label', 'form', 'lang', 'dir', 'hidden', 'tabindex', 'value', 'href', 'rows', 'cols', 'wrap', 'open', 'list'];

    /** Bundan kısa adlarda ("id", "for") benzerlik anlamsızdır. */
    private const MIN_LENGTH = 4;

    /** Bileşen sözleşmesinden bağımsız, her etikete geçen niteliklerin kalıbı. */
    private const PASS_THROUGH = '/^(?:class|data-.+|aria-.+|wire:.+|x-.+|@.+|:.+)$/';

    /** @var array<string, list<string>> Bileşen => özellik adları (önbellek). */
    private array $props = [];

    public function __construct(private readonly ComponentManifest $manifest) {}

    /** Görünüm düzenleyicisi: yalnız bir bileşen (`components.ui.*`) görünümüne bakar. */
    public function inspect(View $view): void
    {
        $attributes = $view->getData()['attributes'] ?? null;

        if ($attributes instanceof ComponentAttributeBag) {
            $this->check(self::componentName($view->name()), array_keys($attributes->getAttributes()));
        }
    }

    /**
     * @param  list<string>  $attributes  Çağrıda yazılan nitelik adları
     */
    public function check(string $component, array $attributes): void
    {
        if (app()->isProduction()) {
            return;
        }

        $props = $this->props($component);

        foreach ($attributes as $attribute) {
            $suggestion = $this->suggestion($attribute, $props);

            if ($suggestion === null) {
                continue;
            }

            $error = UnknownComponentAttribute::make($component, $attribute, $suggestion);

            if (app()->runningUnitTests()) {
                throw $error;
            }

            report($error);
        }
    }

    /** `components.ui.nav.index` => `x-ui.nav`. */
    public static function componentName(string $view): string
    {
        return 'x-'.Str::replaceLast('.index', '', Str::after($view, 'components.'));
    }

    /**
     * Niteliğin yazım hatası olduğu özellik; yoksa null.
     *
     * @param  list<string>  $props
     */
    public function suggestion(string $attribute, array $props): ?string
    {
        $name = Str::camel($attribute);

        if (preg_match(self::PASS_THROUGH, $attribute) === 1 || in_array($name, $props, true) || in_array($name, self::HTML_ATTRIBUTES, true) || strlen($name) < self::MIN_LENGTH) {
            return null;
        }

        $maxDistance = strlen($name) <= self::SHORT_NAME_LENGTH ? self::SHORT_NAME_DISTANCE : self::MAX_DISTANCE;

        foreach ($props as $prop) {
            if (strlen($prop) >= self::MIN_LENGTH && levenshtein($name, $prop) <= $maxDistance) {
                return $prop;
            }
        }

        return null;
    }

    /** @return list<string> */
    private function props(string $component): array
    {
        $contract = $this->manifest->find($component);

        return $this->props[$component] ??= $contract === null
            ? []
            : array_map(fn (ComponentProp $prop): string => $prop->name, $contract->props);
    }
}
