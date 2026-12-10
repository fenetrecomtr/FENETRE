<?php

namespace App\Support\Cms;

use App\Enums\Cms\PageKind;
use App\Models\Cms\CatalogProfileTranslation;
use App\Models\Cms\ContentTranslation;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\PostTranslation;
use App\Site\Publishing\PublishingService;
use App\Site\Routing\SiteUrlPolicy;

/**
 * Ana dilin önekli olduğu eski adres şemasından kalan sistem sayfası bağlantılarını (`/{ana dil}/{slug}`) güncel adrese
 * çevirir. Bu adresler artık 404 verdiği için yayımlı her içerikte düzeltilir; yalnız bağlantının kendisi (bağlantı alanı ya
 * da `href`) değişir, metne ve başka hiçbir bağlantıya dokunulmaz.
 */
final class SeedLinkRefresh
{
    public function __construct(
        private readonly SeedText $text,
        private readonly SiteUrlPolicy $policy,
        private readonly PublishingService $publishing,
    ) {}

    /** @return list<string> Bağlantısı yenilenen (ya da kuru çalıştırmada yenilenecek) içerikler: `başlık (dil)`. */
    public function run(bool $apply): array
    {
        $replacements = $this->replacements();
        $changed = [];

        foreach ([PageTranslation::class, PostTranslation::class, CatalogProfileTranslation::class] as $class) {
            foreach ($class::query()->with($class::contentRelation())->published()->lazyById() as $translation) {
                $blocks = array_map(fn (array $block): array => $this->rewrite($block, $replacements), $translation->blocks);

                if ($blocks === $translation->blocks || ! $translation->hasAvailableContent()) {
                    continue;
                }

                if ($apply) {
                    $this->save($translation, $blocks);
                }

                $changed[] = $translation->displayTitle().' ('.$translation->locale.')';
            }
        }

        return $changed;
    }

    /** @param  array<int, array<string, mixed>>  $blocks */
    private function save(ContentTranslation $translation, array $blocks): void
    {
        $translation->blocks = $blocks;
        $translation->save();
        $this->publishing->publish($translation->content(), $translation->locale);
    }

    /**
     * Eski adres kalıbı => güncel adres. Kalıp yalnız düz bağlantı değerinin ya da `href` değerinin tamamını (sorgu ve
     * parça hariç) eşler.
     *
     * @return array<string, string>
     */
    private function replacements(): array
    {
        $locale = $this->policy->defaultLocale();
        $replacements = [];

        foreach (PageKind::cases() as $kind) {
            if (! $kind->isSystem() || $kind === PageKind::Home) {
                continue;
            }

            $slug = trim((string) trans('site.system_slugs.'.$kind->value, [], $locale), '/');
            $replacements['#(^|href=")'.preg_quote('/'.$locale.'/'.$slug, '#').'/?(?=$|["?\#])#'] = '${1}'.$this->text->link($kind, $locale);
        }

        return $replacements;
    }

    /**
     * @template TKey of array-key
     *
     * @param  array<TKey, mixed>  $values
     * @param  array<string, string>  $replacements
     * @return array<TKey, mixed>
     */
    private function rewrite(array $values, array $replacements): array
    {
        return array_map(fn (mixed $value): mixed => match (true) {
            is_array($value) => $this->rewrite($value, $replacements),
            is_string($value) => (string) preg_replace(array_keys($replacements), array_values($replacements), $value),
            default => $value,
        }, $values);
    }
}
