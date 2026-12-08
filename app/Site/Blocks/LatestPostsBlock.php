<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;
use App\Site\Blog\PostMarkdown;
use App\Site\Blog\PostQuery;
use App\Site\Rendering\SiteContext;
use App\Site\Seo\Markdown\MarkdownText;

/** CANLI: son blog yazıları (kategori/etiket süzgeciyle). */
final class LatestPostsBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-newspaper';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::number('count', 1, 12, default: 3),
            BlockField::reference('category_id', 'cms_post_categories,id'),
            BlockField::reference('tag_id', 'cms_tags,id'),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home];
    }

    /** Bölümdeki yazılarla aynı liste; süzgece uyan yazı yoksa boş. */
    public function markdown(array $state, SiteContext $context): string
    {
        $cards = app(PostQuery::class)->latest($state, $context->locale);

        if ($cards === []) {
            return '';
        }

        return MarkdownText::join([
            MarkdownText::heading(2, trim((string) ($state['title'] ?? '')) ?: (string) __('site_blog.latest_posts.title', [], $context->locale)),
            PostMarkdown::list($cards),
        ]);
    }
}
