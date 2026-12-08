<?php

namespace App\Support\Seo\Geo;

use App\Models\SeoTextFile;
use App\Support\Seo\Data\TextFileContext;
use App\Support\Seo\Enums\TextFileKey;
use App\Support\Seo\Enums\TextFileMode;
use App\Support\Seo\Geo\Generators\HumansGenerator;
use App\Support\Seo\Geo\Generators\LlmsFullGenerator;
use App\Support\Seo\Geo\Generators\LlmsGenerator;
use App\Support\Seo\Geo\Generators\PassThroughGenerator;
use App\Support\Seo\Geo\Generators\RobotsGenerator;
use App\Support\Seo\Geo\Generators\SecurityTxtGenerator;
use App\Support\Seo\Geo\Generators\TextFileGenerator;
use App\Support\Seo\SiteIdentity;

/**
 * Bir SeoTextFile kaydının yayımlanacak metnini üretir.
 * manual: yalnızca elle gövde; generated: yalnızca otomatik; generated_plus_manual: üst ek + otomatik + alt ek.
 * Kaydedilmemiş (form durumundan kurulmuş) modeller de işlenebilir; önizleme bu yoldan çalışır.
 */
final class TextFileRenderer
{
    public function __construct(private readonly SiteIdentity $site) {}

    public function render(SeoTextFile $file): string
    {
        $before = trim((string) $file->content_before);

        if ($file->mode === TextFileMode::Manual) {
            return $this->finish([$before]);
        }

        $generated = $this->generatorFor($file->key)->generate(new TextFileContext($file, $this->site));

        if ($file->mode === TextFileMode::Generated) {
            return $this->finish([$generated]);
        }

        return $this->finish([$before, $generated, trim((string) $file->content_after)]);
    }

    /** @param  list<string>  $parts */
    private function finish(array $parts): string
    {
        $parts = array_values(array_filter($parts, fn (string $part): bool => trim($part) !== ''));
        $text = str_replace(["\r\n", "\r"], "\n", implode("\n\n", $parts));

        return $text === '' ? '' : $text."\n";
    }

    private function generatorFor(TextFileKey $key): TextFileGenerator
    {
        return match ($key) {
            TextFileKey::Robots => app(RobotsGenerator::class),
            TextFileKey::Llms => app(LlmsGenerator::class),
            TextFileKey::LlmsFull => app(LlmsFullGenerator::class),
            TextFileKey::Humans => app(HumansGenerator::class),
            TextFileKey::Security => app(SecurityTxtGenerator::class),
            TextFileKey::Ads, TextFileKey::AppAds, TextFileKey::Custom => app(PassThroughGenerator::class),
        };
    }
}
