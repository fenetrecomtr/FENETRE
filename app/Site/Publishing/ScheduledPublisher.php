<?php

namespace App\Site\Publishing;

use App\Models\Cms\CatalogProfileTranslation;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\PostTranslation;
use App\Site\Publishing\Events\ScheduledPublishFailed;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Zamanı gelen zamanlanmış içerikleri yayına alır (dakikalık komut bunu çağırır).
 * Tek içeriğin hatası diğerlerini durdurmaz; hata `ScheduledPublishFailed` olayı ile bildirilir.
 */
final class ScheduledPublisher
{
    /** @var list<class-string<Model>> */
    private const TRANSLATIONS = [PageTranslation::class, PostTranslation::class, CatalogProfileTranslation::class];

    public function __construct(private readonly PublishingService $publishing) {}

    /**
     * @return array{published: int, failed: int}
     */
    public function run(): array
    {
        $published = 0;
        $failed = 0;

        foreach (self::TRANSLATIONS as $class) {
            foreach ($class::query()->due()->orderBy('scheduled_at')->lazyById() as $translation) {
                try {
                    $published += $this->publishing->publishDue($translation) === null ? 0 : 1;
                } catch (Throwable $exception) {
                    $failed++;
                    ScheduledPublishFailed::dispatch($translation, $exception->getMessage());
                }
            }
        }

        return ['published' => $published, 'failed' => $failed];
    }
}
