<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

/**
 * Membersihkan isi artikel dan halaman sesuai allowlist redaksi.
 */
class ContentSanitizerService
{
    private readonly HtmlSanitizerInterface $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig)
            ->allowElement('a', ['href', 'title', 'target'])
            ->allowElement('blockquote', ['cite'])
            ->allowElement('br')
            ->allowElement('caption')
            ->allowElement('code')
            ->allowElement('div')
            ->allowElement('em')
            ->allowElement('figcaption')
            ->allowElement('figure')
            ->allowElement('h2')
            ->allowElement('h3')
            ->allowElement('h4')
            ->allowElement('hr')
            ->allowElement('iframe', ['allow', 'allowfullscreen', 'height', 'loading', 'src', 'title', 'width'])
            ->allowElement('img', ['alt', 'height', 'loading', 'src', 'width'])
            ->allowElement('li')
            ->allowElement('ol', ['start'])
            ->allowElement('p')
            ->allowElement('pre')
            ->allowElement('s')
            ->allowElement('strong')
            ->allowElement('table')
            ->allowElement('tbody')
            ->allowElement('td', ['colspan', 'rowspan'])
            ->allowElement('th', ['colspan', 'rowspan', 'scope'])
            ->allowElement('thead')
            ->allowElement('tr')
            ->allowElement('u')
            ->allowElement('ul')
            ->dropElement('script')
            ->dropElement('style')
            ->dropElement('object')
            ->dropElement('embed')
            ->dropElement('form')
            ->dropElement('input')
            ->forceAttribute('a', 'rel', 'noopener nofollow')
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeMedias()
            ->forceHttpsUrls()
            ->withMaxInputLength(5_000_000);

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function sanitize(string $html): string
    {
        return $this->removeDisallowedIframes($this->sanitizer->sanitize($html));
    }

    /**
     * Iframe hanya boleh berasal dari YouTube, sesuai kebijakan redaksi.
     */
    private function removeDisallowedIframes(string $html): string
    {
        if (! str_contains($html, '<iframe')) {
            return $html;
        }

        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $allowedHosts = [
            'youtube.com',
            'www.youtube.com',
            'youtube-nocookie.com',
            'www.youtube-nocookie.com',
        ];

        foreach (iterator_to_array($document->getElementsByTagName('iframe')) as $iframe) {
            $host = strtolower((string) parse_url($iframe->getAttribute('src'), PHP_URL_HOST));
            $host = str_starts_with($host, 'www.') ? substr($host, 4) : $host;

            if (! in_array($host, $allowedHosts, true)) {
                $iframe->parentNode?->removeChild($iframe);
            }
        }

        return trim($document->saveHTML() ?: '');
    }

    /**
     * Teks polos untuk deteksi kata kunci, excerpt, dan pencarian.
     */
    public function plainText(string $html): string
    {
        return trim(html_entity_decode(strip_tags($this->sanitize($html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
