<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;
use App\Site\Forms\FormPresenter;
use App\Site\Rendering\SiteContext;
use App\Site\Seo\Markdown\ContactDetailsMarkdown;
use App\Site\Seo\Markdown\MarkdownText;

/** İletişim ya da demo talebi formu; alanlar ve rıza metni sürümü seçilebilir. */
final class ContactFormBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-envelope';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::textarea('intro', max: 600),
            BlockField::select('form_key', ['contact', 'demo_request'], required: true),
            BlockField::toggle('show_phone', true),
            BlockField::toggle('show_company', true),
            BlockField::text('consent_version', required: true, max: 20),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Contact, BlockSet::Page];
    }

    /** Rıza metni sürümü anahtar hiç verilmezse (tohum, içe aktarma) ilk sürüm varsayılır; panelden boş gelen değer varsayılanı ezer ve zorunlu alan hatası verir. */
    public function defaults(): array
    {
        return [...parent::defaults(), 'consent_version' => FormPresenter::DEFAULT_CONSENT_VERSION];
    }

    /** Form alanları ve iç değerler (form anahtarı, rıza metni sürümü) metne girmez: yalnız başlık ve giriş. */
    protected function textSchema(): array
    {
        return array_values(array_filter($this->fields(), fn (BlockField $field): bool => in_array($field->name, ['title', 'intro'], true)));
    }

    /** Başlık, giriş ve ayarlardaki iletişim bilgileri. */
    public function markdown(array $state, SiteContext $context): string
    {
        return MarkdownText::join([parent::markdown($state, $context), app(ContactDetailsMarkdown::class)->for($context->locale)]);
    }
}
