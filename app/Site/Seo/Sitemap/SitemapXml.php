<?php

namespace App\Site\Seo\Sitemap;

use Carbon\CarbonInterface;
use XMLWriter;

/** Site haritası XML'i üretir (sitemaps.org 0.9 + xhtml hreflang + görsel uzantıları); tüm metin kaçışlıdır. */
final class SitemapXml
{
    private const NS = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    /** Bir adres için en çok görsel (sitemap-image sınırı 1000). */
    public const MAX_IMAGES = 1000;

    /** @param  iterable<SitemapEntry>  $entries */
    public function urlset(iterable $entries): string
    {
        $xml = $this->open();
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', self::NS);
        $xml->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');
        $xml->writeAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');

        foreach ($entries as $entry) {
            $xml->startElement('url');
            $xml->writeElement('loc', $entry->loc);

            if ($entry->lastmod !== null) {
                $xml->writeElement('lastmod', $entry->lastmod->toIso8601String());
            }

            foreach ($entry->alternates as $hreflang => $href) {
                $xml->startElement('xhtml:link');
                $xml->writeAttribute('rel', 'alternate');
                $xml->writeAttribute('hreflang', (string) $hreflang);
                $xml->writeAttribute('href', $href);
                $xml->endElement();
            }

            foreach (array_slice($entry->images, 0, self::MAX_IMAGES) as $image) {
                $xml->startElement('image:image');
                $xml->writeElement('image:loc', $image);
                $xml->endElement();
            }

            if ($entry->changefreq !== null) {
                $xml->writeElement('changefreq', $entry->changefreq);
            }

            if ($entry->priority !== null) {
                $xml->writeElement('priority', $entry->priority);
            }

            $xml->endElement();
        }

        return $this->close($xml);
    }

    /** @param  iterable<array{loc: string, lastmod: ?CarbonInterface}>  $parts */
    public function index(iterable $parts): string
    {
        $xml = $this->open();
        $xml->startElement('sitemapindex');
        $xml->writeAttribute('xmlns', self::NS);

        foreach ($parts as $part) {
            $xml->startElement('sitemap');
            $xml->writeElement('loc', $part['loc']);

            if ($part['lastmod'] !== null) {
                $xml->writeElement('lastmod', $part['lastmod']->toIso8601String());
            }

            $xml->endElement();
        }

        return $this->close($xml);
    }

    private function open(): XMLWriter
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');

        return $xml;
    }

    private function close(XMLWriter $xml): string
    {
        $xml->endDocument();

        return $xml->outputMemory();
    }
}
