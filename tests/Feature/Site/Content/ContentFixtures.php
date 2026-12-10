<?php

namespace Tests\Feature\Site\Content;

use App\Models\Cms\FaqGroup;
use App\Models\Cms\FaqItem;
use App\Settings\GeneralSettings;
use App\Site\Settings\SiteSettings;
use App\Support\Media\MediaFolders;
use App\Support\Media\MediaUploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** İçerik bölümleri ve sayfa şablonu testlerinin veri kurucuları. */
final class ContentFixtures
{
    /** Bloğu Filament Builder biçiminde üretir. */
    public static function block(string $type, array $data = []): array
    {
        return ['type' => $type, 'data' => $data];
    }

    /**
     * SSS grubu ve maddeleri üretir.
     *
     * @param  list<array{question: array<string, string>, answer: array<string, string>, active?: bool, featured?: bool}>  $items
     * @param  array<string, string>  $name  Dil => grup adı.
     */
    public static function faqGroup(string $key, array $name, array $items): FaqGroup
    {
        $group = new FaqGroup(['key' => $key, 'sort_order' => 0, 'is_active' => true]);
        $group->setTranslations('name', $name);
        $group->save();

        foreach ($items as $index => $row) {
            $item = new FaqItem([
                'group_id' => $group->getKey(),
                'sort_order' => $index + 1,
                'is_featured' => $row['featured'] ?? false,
                'is_active' => $row['active'] ?? true,
            ]);
            $item->setTranslations('question', $row['question']);
            $item->setTranslations('answer', $row['answer']);
            $item->save();
        }

        return $group;
    }

    /** Her desteklenen dilde aynı metni veren dil eşlemesi. */
    public static function everywhere(string $text): array
    {
        return array_fill_keys(array_keys(config('locales.supported')), $text);
    }

    /** Gerçek PNG yükler (özgün adıyla) ve medya kaydını döndürür. */
    public static function image(string $name = 'ekran.png'): Media
    {
        Storage::fake(config('media-library.disk_name'));

        ob_start();
        imagepng(imagecreatetruecolor(40, 20));
        $bytes = (string) ob_get_clean();

        return app(MediaUploader::class)->store(UploadedFile::fake()->createWithContent($name, $bytes), self::everywhere('Alt'));
    }

    /** İndirilebilir bir PDF kaydı üretir. */
    public static function pdf(string $name = 'fiyat-listesi.pdf'): Media
    {
        Storage::fake(config('media-library.disk_name'));

        return app(MediaUploader::class)->owner()
            ->addMediaFromString('%PDF-1.4 '.str_repeat('x', 2048))
            ->usingFileName($name)
            ->toMediaCollection(MediaFolders::DOCUMENT_COLLECTION);
    }

    /**
     * Şirket künyesini ve iletişim ayarlarını yazar; verilmeyen alan boş kalır.
     *
     * @param  array<string, string|null>  $entity
     */
    public static function legalEntity(array $entity = [], ?string $address = null, ?string $phone = null, ?string $email = null): void
    {
        $site = app(SiteSettings::class);
        $site->legal_entity = [
            'company_name' => null, 'representative' => null, 'registry_number' => null, 'mersis_number' => null,
            'tax_number' => null, 'tax_office' => null, 'kep_address' => null, 'trade_registry_court' => null,
            ...$entity,
        ];
        $site->save();

        $general = app(GeneralSettings::class);
        $general->address = $address;
        $general->phone = $phone;
        $general->support_email = $email;
        $general->save();
    }

    /**
     * Sayfa HTML'indeki JSON-LD düğümleri.
     *
     * @return list<array<string, mixed>>
     */
    public static function jsonLd(string $html): array
    {
        preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $match);

        return $match === [] ? [] : (array) (json_decode($match[1], true)['@graph'] ?? []);
    }

    /** JSON-LD içinde, türü verilen düğüm sayısı. */
    public static function countType(string $html, string $type): int
    {
        return count(array_filter(self::jsonLd($html), fn (array $node): bool => in_array($type, (array) ($node['@type'] ?? []), true)));
    }
}
