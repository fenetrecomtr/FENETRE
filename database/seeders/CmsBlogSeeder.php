<?php

namespace Database\Seeders;

use App\Models\Cms\Author;
use App\Models\Cms\Post;
use App\Models\Cms\PostCategory;
use App\Models\Cms\PostTranslation;
use App\Models\Cms\Tag;
use App\Settings\GeneralSettings;
use App\Site\Publishing\PublishingService;
use App\Support\Cms\SeedBlogContent;
use App\Support\Cms\SeedSeo;
use App\Support\Cms\SeedText;
use App\Support\Lang\Locales;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Blog tohumu: yazar, kategoriler, etiketler ve 5 dilde yayımlanmış yazılar (kapak çizimiyle). Taksonomi öğeleri
 * yoksa oluşturulur; yazının kaynak dildeki adresi zaten kayıtlıysa o yazı atlanır, böylece yeniden çalıştırma
 * kopya üretmez ve editörün düzenlediği/sildiği yazıya dokunmaz.
 */
class CmsBlogSeeder extends Seeder
{
    public function run(SeedText $text, SeedBlogContent $blog, PublishingService $publishing, SeedSeo $seo, GeneralSettings $general): void
    {
        $locales = Locales::codes();
        $source = (string) config('locales.source');

        $author = $this->author($text, $locales, $general);
        $categories = $this->categories($text, $locales);
        $tags = $this->tags($text, $locales);
        $index = 0;

        foreach (SeedBlogContent::POSTS as $key => $definition) {
            $cover = $index++;
            $sourceSlug = $text->get('cms_seed_blog.posts.'.$key.'.slug', $source);

            if (PostTranslation::query()->where('locale', $source)->where('slug', $sourceSlug)->exists()) {
                continue;
            }

            // Yazı, çevirileri ve yayımı tek işlemdir: yarıda kalırsa yetim kayıt kalmaz ve yeniden çalıştırma yazıyı baştan yazar.
            DB::transaction(function () use ($categories, $definition, $author, $tags, $text, $key, $locales, $blog, $cover, $seo, $publishing): void {
                $post = Post::query()->create([
                    'category_id' => $categories[$definition['category']]->getKey(),
                    'author_id' => $author->getKey(),
                    'is_featured' => $definition['featured'],
                ]);
                $post->tags()->sync(array_map(fn (string $tag): int => $tags[$tag]->getKey(), $definition['tags']));

                $alt = array_combine($locales, array_map(fn (string $locale): string => $text->get('cms_seed_blog.posts.'.$key.'.headline', $locale), $locales));
                $coverId = $blog->cover($key, $cover, $alt)->getKey();

                foreach ($locales as $locale) {
                    $data = $blog->post($key, $locale, $coverId);

                    $post->translations()->create([
                        'locale' => $locale,
                        'title' => $data['title'],
                        'slug' => $data['slug'],
                        'excerpt' => $data['excerpt'],
                        'blocks' => $data['blocks'],
                    ]);

                    $seo->write($post, $locale, $data['title'], $data['excerpt'], 'BlogPosting', 'article');

                    $publishing->publish($post, $locale, now()->subDays($definition['days_ago']));
                }
            });
        }
    }

    /**
     * Yayın kimliği olarak marka adı kullanılır (ayardan); unvan ve tanıtım metni dil başınadır.
     *
     * @param  list<string>  $locales
     */
    private function author(SeedText $text, array $locales, GeneralSettings $general): Author
    {
        $author = Author::query()->where('slug', 'editorial')->first();

        if ($author !== null) {
            return $author;
        }

        $author = new Author(['slug' => 'editorial', 'name' => $general->brand_name, 'is_active' => true, 'sort_order' => 1]);

        foreach (['job_title', 'bio'] as $field) {
            $author->setTranslations($field, array_combine($locales, array_map(
                fn (string $locale): string => $text->get('cms_seed.author.'.$field, $locale),
                $locales,
            )));
        }

        $author->save();

        return $author;
    }

    /**
     * @param  list<string>  $locales
     * @return array<string, PostCategory>
     */
    private function categories(SeedText $text, array $locales): array
    {
        $categories = [];

        foreach (SeedBlogContent::CATEGORIES as $order => $key) {
            $category = PostCategory::query()->where('key', $key)->first() ?? new PostCategory(['key' => $key, 'sort_order' => $order + 1, 'is_active' => true]);

            if (! $category->exists) {
                foreach (['name', 'slug', 'description'] as $field) {
                    $category->setTranslations($field, array_combine($locales, array_map(
                        fn (string $locale): string => $text->get('cms_seed.categories.'.$key.'.'.$field, $locale),
                        $locales,
                    )));
                }

                $category->save();
            }

            $categories[$key] = $category;
        }

        return $categories;
    }

    /**
     * @param  list<string>  $locales
     * @return array<string, Tag>
     */
    private function tags(SeedText $text, array $locales): array
    {
        $tags = [];

        foreach (SeedBlogContent::TAGS as $key) {
            $slug = $text->get('cms_seed.tags.'.$key.'.slug', (string) config('locales.source'));
            $tag = Tag::query()->where('slug->'.config('locales.source'), $slug)->first();

            if ($tag === null) {
                $tag = new Tag;

                foreach (['name', 'slug'] as $field) {
                    $tag->setTranslations($field, array_combine($locales, array_map(
                        fn (string $locale): string => $text->get('cms_seed.tags.'.$key.'.'.$field, $locale),
                        $locales,
                    )));
                }

                $tag->save();
            }

            $tags[$key] = $tag;
        }

        return $tags;
    }
}
