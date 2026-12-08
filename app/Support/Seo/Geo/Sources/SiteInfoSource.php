<?php

namespace App\Support\Seo\Geo\Sources;

use App\Support\Seo\Data\LlmsItem;
use App\Support\Seo\SiteIdentity;
use App\Support\Seo\Text;

/** Site bilgisi: iletişim kanalları (GeneralSettings'ten okunur, yazılmaz). */
final class SiteInfoSource implements ContentSource
{
    public function key(): string
    {
        return 'site';
    }

    public function label(string $locale): string
    {
        return __('seo.llms.sections.site', [], $locale);
    }

    public function items(string $locale, SiteIdentity $site): iterable
    {
        $general = $site->general;

        $contact = array_filter([
            $general->support_email ? __('seo.llms.contact.email', [], $locale).': '.Text::singleLine($general->support_email) : null,
            $general->phone ? __('seo.llms.contact.phone', [], $locale).': '.Text::singleLine($general->phone) : null,
            $general->whatsapp ? __('seo.llms.contact.whatsapp', [], $locale).': '.Text::singleLine($general->whatsapp) : null,
            $general->address ? __('seo.llms.contact.address', [], $locale).': '.Text::singleLine($general->address) : null,
        ]);

        yield new LlmsItem(
            title: __('seo.llms.contact.title', [], $locale),
            url: $site->url(),
            summary: implode(' | ', $contact),
            markdown: implode("\n", array_map(fn (string $line): string => '- '.$line, $contact)),
        );
    }
}
