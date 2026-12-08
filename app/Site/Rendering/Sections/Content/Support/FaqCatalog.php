<?php

namespace App\Site\Rendering\Sections\Content\Support;

use App\Models\Cms\FaqGroup;
use App\Models\Cms\FaqItem;
use App\Site\Rendering\SiteContext;

/**
 * SSS verisinin tek okuma noktası (blok ve SSS sayfası ortak kullanır): yalnız etkin gruplar ve etkin sorular;
 * sorusu o dilde olmayan madde gösterilmez. Cevap HTML'i basılmadan önce `RichContent` ile süzülür.
 */
final class FaqCatalog
{
    public function __construct(private readonly RichContent $content) {}

    /**
     * Tek grup (SSS bloğu için).
     *
     * @return array{key: string, name: string, items: list<array{question: string, answer: string}>}|null Etkin değilse ya da maddesi yoksa null.
     */
    public function group(mixed $id, SiteContext $context, bool $onlyFeatured = false): ?array
    {
        $group = FaqGroup::query()->where('is_active', true)->find(is_numeric($id) ? (int) $id : 0);

        return $group === null ? null : $this->describe($group, $context, $onlyFeatured);
    }

    /**
     * Gösterilecek tüm gruplar, sıralı; maddesi olmayan grup atlanır (SSS sayfası için).
     *
     * @return list<array{key: string, name: string, items: list<array{question: string, answer: string}>}>
     */
    public function groups(SiteContext $context): array
    {
        $groups = FaqGroup::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();

        return $groups
            ->map(fn (FaqGroup $group): ?array => $this->describe($group, $context))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array{key: string, name: string, items: list<array{question: string, answer: string}>}|null
     */
    private function describe(FaqGroup $group, SiteContext $context, bool $onlyFeatured = false): ?array
    {
        $items = $group->items()
            ->where('is_active', true)
            ->when($onlyFeatured, fn ($query) => $query->where('is_featured', true))
            ->get()
            ->map(fn (FaqItem $item): ?array => $this->item($item, $context))
            ->filter()
            ->values()
            ->all();

        if ($items === []) {
            return null;
        }

        return ['key' => $group->key, 'name' => trim((string) $group->getTranslation('name', $context->locale)), 'items' => $items];
    }

    /** @return array{question: string, answer: string}|null */
    private function item(FaqItem $item, SiteContext $context): ?array
    {
        $question = trim((string) $item->getTranslation('question', $context->locale, false));
        $answer = $this->content->prepare(
            $this->content->paragraphs((string) $item->getTranslation('answer', $context->locale, false)),
            $context,
            headings: false,
        );

        return $question === '' || $answer === '' ? null : ['question' => $question, 'answer' => $answer];
    }
}
