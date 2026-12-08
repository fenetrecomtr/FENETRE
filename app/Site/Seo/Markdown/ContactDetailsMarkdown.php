<?php

namespace App\Site\Seo\Markdown;

use App\Support\Site\BrandContact;

/** İletişim bilgileri kartının Markdown karşılığı: sayfadaki kartla aynı kaynak (`BrandContact`) ve aynı etiketler. */
final class ContactDetailsMarkdown
{
    public function __construct(private readonly BrandContact $contact) {}

    /** Tanımlı hiçbir bilgi yoksa boş. */
    public function for(string $locale): string
    {
        $contact = $this->contact->forLocale($locale);

        if ($contact['isEmpty']) {
            return '';
        }

        $line = fn (string $key): string => (string) __('site_forms.contact.'.$key, [], $locale);
        $entry = fn (string $key, string $value): string => $line($key).': '.$value;
        $items = [
            $contact['phone'] === null ? null : $entry('phone', MarkdownText::link($contact['phone']['display'], $contact['phone']['href'])),
            $contact['whatsapp'] === null ? null : $entry('whatsapp', MarkdownText::link($contact['whatsapp']['display'], $contact['whatsapp']['href'])),
            $contact['email'] === null ? null : $entry('email', MarkdownText::link($contact['email']['address'], $contact['email']['href'])),
            $contact['address'] === null ? null : $entry('address', (string) preg_replace('/\s*\R\s*/u', ', ', $contact['address'])),
        ];

        foreach ($contact['hours'] as $row) {
            $items[] = $line('hours').' ('.$row['label'].'): '.($row['closed'] ? $line('closed') : $row['opens'].'–'.$row['closes']);
        }

        return MarkdownText::join([MarkdownText::heading(3, $line('title')), MarkdownText::list($items)]);
    }
}
