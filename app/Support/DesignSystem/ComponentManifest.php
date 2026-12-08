<?php

namespace App\Support\DesignSystem;

use Illuminate\Support\Str;
use LogicException;

/**
 * Bileşen sözleşmelerinin dizini. Veri, bileşen ailesi başına ayrı dosyadadır (`app/Support/DesignSystem/Manifest/*.php`,
 * her biri `ProvidesComponentContracts`); yeni bir aile dosyası eklemek yeterlidir, burada liste tutulmaz.
 *
 * Ortak API kuralları (her sözleşme bunlara uyar):
 * - `variant`  görsel anlam; izinli değerler `ComponentVariants` ile tek yerde, ilk değer varsayılan.
 * - `size`     `sm | md | lg` (varsayılan `md`). `lg` anlamsızsa yalnız `sm | md` sunulur ve gerekçesi bileşen başlığına yazılır.
 *              Boyutlar ekran genişliğine göre değişmez.
 * - `as`       kök etiketi değiştirir (anlam çağıranındır); `href` verilirse bileşen bağlantı olur ve adres `SafeHref`'ten geçer.
 * - `invalid`  alan hatalı: `aria-invalid` ve hata metni bağı. `disabled` etkileşim kapalı. `loading` bekleme: gösterge + `aria-busy`.
 * - `label`    görünür metni olmayan denetimin erişilebilir adı.
 * - Bilinmeyen değer testte istisna, geliştirmede rapor, üretimde varsayılandır (`ComponentVariants`).
 */
final class ComponentManifest
{
    /** Tasarım sisteminin güncel sürümü (tek sabit); değişiklik günlüklerinin ilk kaydı bu sürümdür. */
    public const VERSION = '2.6';

    /** Sürüm => yayın tarihi (bilinenler; 1.0 ve 2.0 için kayıt tutulmamıştır). Değişiklik günlüğü sayfası başlıkta gösterir. */
    public const RELEASES = ['2.6' => '2026-12-08', '2.5' => '2026-12-08', '2.4' => '2026-12-07', '2.3' => '2026-12-04', '2.2' => '2026-12-04', '2.1' => '2026-12-04'];

    /** Kataloğun son bağımsız denetim tarihi (axe-core, WCAG 2.2 AA, tüm katalog sayfaları); her denetimde güncellenir. */
    public const AUDITED_ON = '2026-12-07';

    /** @var array<string, ComponentContract> */
    private array $contracts = [];

    /** @var array<string, string> Bileşen adı => kategori (kaynak veri dosyasının adı: `forms`, `navigation` ...). */
    private array $categories = [];

    /**
     * @param  iterable<ComponentContract>  $contracts
     * @param  array<string, string>  $categories  Bileşen adı => kategori
     */
    public function __construct(iterable $contracts, array $categories = [])
    {
        $this->categories = $categories;

        foreach ($contracts as $contract) {
            if (isset($this->contracts[$contract->name])) {
                throw new LogicException("Component \"{$contract->name}\" is declared twice in the manifest.");
            }

            $this->contracts[$contract->name] = $contract;
        }

        ksort($this->contracts);
    }

    /** `Manifest/` altındaki tüm veri dosyalarından kurulan manifest. */
    public static function discover(): self
    {
        $contracts = [];
        $categories = [];

        foreach (glob(__DIR__.'/Manifest/*.php') ?: [] as $file) {
            $class = __NAMESPACE__.'\\Manifest\\'.Str::before(basename($file), '.php');

            if (! is_subclass_of($class, ProvidesComponentContracts::class)) {
                throw new LogicException("{$class} must implement ".ProvidesComponentContracts::class.'.');
            }

            foreach ($class::contracts() as $contract) {
                $contracts[] = $contract;
                $categories[$contract->name] = Str::lower(Str::before(basename($file), '.php'));
            }
        }

        return new self($contracts, $categories);
    }

    /** İstek boyunca tek kez okunan manifest (katalog görünümleri için). */
    public static function shared(): self
    {
        return once(fn (): self => self::discover());
    }

    /** @return array<string, ComponentContract> Ad sırasıyla. */
    public function all(): array
    {
        return $this->contracts;
    }

    /** Bileşenin kategorisi (kaynak veri dosyası: `forms`, `navigation`, `overlays`, `data`, `primitives`, `sections`); bilinmiyorsa null. */
    public function category(string $name): ?string
    {
        return $this->categories[$name] ?? null;
    }

    public function find(string $name): ?ComponentContract
    {
        return $this->contracts[$name] ?? null;
    }
}
