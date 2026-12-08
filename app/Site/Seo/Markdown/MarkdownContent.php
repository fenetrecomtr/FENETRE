<?php

namespace App\Site\Seo\Markdown;

use Carbon\CarbonInterface;

/** Bir işleyicinin ürettiği Markdown ikizi gövdesi: sıralı parçalar (boş olan atlanır) ve içeriğin son değişiklik anı. */
final readonly class MarkdownContent
{
    /** @param  list<string>  $parts */
    private function __construct(
        private array $parts,
        public ?CarbonInterface $modified,
    ) {}

    /**
     * Sayfa başlığı (H1), kısa açıklama ve gövde parçaları.
     *
     * @param  list<string>  $parts
     */
    public static function page(string $title, string $lead, array $parts, ?CarbonInterface $modified): self
    {
        return new self(['# '.$title, $lead, ...$parts], $modified);
    }

    /** Aynı içerik, sona eklenen parçalarla. */
    public function with(string ...$parts): self
    {
        return new self([...$this->parts, ...array_values($parts)], $this->modified);
    }

    /** Aynı içerik; listelenen kayıtlar daha yeniyse son değişiklik anı onlara çekilir. */
    public function modifiedAtLeast(?CarbonInterface ...$moments): self
    {
        $moments = array_filter([$this->modified, ...array_values($moments)]);

        return new self($this->parts, $moments === [] ? null : max($moments));
    }

    public function body(): string
    {
        return MarkdownText::join($this->parts).PHP_EOL;
    }
}
