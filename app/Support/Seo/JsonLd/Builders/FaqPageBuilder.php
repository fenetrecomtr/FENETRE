<?php

namespace App\Support\Seo\JsonLd\Builders;

/** SSS sayfası: soru-cevap çiftleri; cevaplar düz metne indirgenir. Çift yoksa düğüm atlanır. */
final class FaqPageBuilder implements JsonLdBuilder
{
    /** @param  list<array{question: string, answer: string}>  $pairs */
    public function __construct(private readonly string $pageUrl, private readonly array $pairs) {}

    public function build(): ?array
    {
        $entities = [];

        foreach ($this->pairs as $pair) {
            $question = trim($pair['question']);
            $answer = trim(strip_tags($pair['answer']));

            if ($question !== '' && $answer !== '') {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => $question,
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
                ];
            }
        }

        return $entities === [] ? null : ['@type' => 'FAQPage', '@id' => $this->pageUrl.'#faq', 'mainEntity' => $entities];
    }
}
