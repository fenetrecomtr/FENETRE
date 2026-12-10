<?php

namespace App\Site\Rendering\Sections\Content\Support;

use App\Site\Blocks\HtmlText;

/**
 * Bir sayfadaki tüm SSS yapısal verisini TEK `FAQPage` düğümünde toplar. Düğümler üç kaynaktan gelebilir:
 * SSS bloklarının katkısı, SSS sayfasının gösterdiği gruplar ve panelde elle girilen JSON-LD. Hepsi birleştirilir,
 * aynı soru bir kez yazılır (önce gelen kazanır) ve düğüm sayfa düğümünün `@id` değerine bağlanır; böylece panelde
 * sayfa türü "FAQPage" seçilmiş olsa bile grafikte ikinci bir FAQPage doğmaz.
 */
final class FaqSchema
{
    /**
     * @param  list<array{question: string, answer: string}>  $items  Cevaplar HTML'dir; düz metne çevrilir.
     * @return array<string, mixed>|null Madde yoksa null.
     */
    public function node(array $items): ?array
    {
        if ($items === []) {
            return null;
        }

        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => HtmlText::plain($item['answer'])],
            ], $items),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $nodes  Sayfanın yapısal veri düğümleri (her tür).
     * @param  string  $pageId  Sayfa düğümünün `@id` değeri; SSS düğümü kendi kimliği yoksa buna bağlanır.
     * @return list<array<string, mixed>> SSS düğümleri tek düğüme indirilmiş liste (diğer düğümler yerinde kalır).
     */
    public function consolidate(array $nodes, string $pageId): array
    {
        $faq = array_values(array_filter($nodes, $this->isFaq(...)));

        if ($faq === []) {
            return $nodes;
        }

        // İlk düğümün alanları kazanır: ters sırada birleştirilir.
        $merged = array_merge(...array_reverse($faq));
        $merged['@id'] = collect($faq)->pluck('@id')->filter()->first() ?? $pageId;
        $merged['mainEntity'] = $this->questions($faq);

        $rest = array_values(array_filter($nodes, fn (array $node): bool => ! $this->isFaq($node)));

        return [...$rest, $merged];
    }

    /** @param  array<string, mixed>  $node */
    private function isFaq(array $node): bool
    {
        return in_array('FAQPage', (array) ($node['@type'] ?? []), true);
    }

    /**
     * Tüm düğümlerin soruları, soru adına göre tekilleştirilmiş (ilk görülen kalır).
     *
     * @param  list<array<string, mixed>>  $faq
     * @return list<array<string, mixed>>
     */
    private function questions(array $faq): array
    {
        $questions = [];

        foreach ($faq as $node) {
            // schema.org tek soruyu liste olmadan, doğrudan nesne olarak da kabul eder.
            $entities = (array) ($node['mainEntity'] ?? []);
            $entities = array_is_list($entities) ? $entities : [$entities];

            foreach ($entities as $question) {
                if (! is_array($question)) {
                    continue;
                }

                $name = mb_strtolower(trim((string) ($question['name'] ?? '')));

                if ($name !== '' && ! isset($questions[$name])) {
                    $questions[$name] = $question;
                }
            }
        }

        return array_values($questions);
    }
}
