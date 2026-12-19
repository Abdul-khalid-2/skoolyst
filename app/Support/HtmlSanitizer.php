<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * [SK-SEC-020a | 2026-12-19] Announcement jaisa user ka HTML mehfooz karta hai (package ke baghair).
 * Regex ki jagah HTML ko parse karta hai: sirf allowlist ke tag/attribute bachte hain,
 * link/image ka URL sirf http, https, mailto, tel ya apni site ka (relative) ho sakta hai.
 */
class HtmlSanitizer
{
    // Wohi tag jo pehle strip_tags mein allowed the
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'a', 'img',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'code',
    ];

    // Ye tag poore (andar ke text samet) hata diye jaate hain; baqi ghair-allowed tag ka sirf matn rehta hai
    private const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'svg', 'math',
        'template', 'noscript', 'textarea', 'select', 'button', 'link', 'meta', 'base', 'title', 'head',
    ];

    private const ALLOWED_ATTRS = [
        'a' => ['href', 'title'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
    ];

    private const ALLOWED_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        // <?xml encoding> se Urdu/UTF-8 theek parse hota hai
        $dom->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $dom->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }

        self::cleanChildren($body);

        $out = '';
        foreach ($body->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return $out;
    }

    private static function cleanChildren(DOMNode $parent): void
    {
        // Live list ki jagah copy, kyunke andar node hat/badal rahe hote hain
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if (! $node instanceof DOMElement) {
                // Text rehta hai; comment/processing instruction hata do
                if ($node->nodeType !== XML_TEXT_NODE && $node->nodeType !== XML_CDATA_SECTION_NODE) {
                    $parent->removeChild($node);
                }
                continue;
            }

            $tag = strtolower($node->nodeName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $parent->removeChild($node);
                continue;
            }

            self::cleanChildren($node);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // Tag hata do, andar ka (pehle se saaf) matn/children uski jagah rakho
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            self::cleanAttributes($node, $tag);
        }
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRS[$tag] ?? [];

        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);

            if (! in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->nodeName);
                continue;
            }

            if (($name === 'href' || $name === 'src') && ! self::isSafeUrl($attr->nodeValue)) {
                $el->removeAttribute($attr->nodeName);
            }
        }

        if ($tag === 'a' && $el->hasAttribute('href')) {
            // Bahar ke link par window.opener ka khatra nahi
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function isSafeUrl(string $url): bool
    {
        // DOM entities pehle hi decode kar chuka; browser jo spaces/control chars nigal jata hai wo bhi hata do
        $url = preg_replace('/[\x00-\x20\x7f]+/u', '', $url) ?? '';

        if ($url === '') {
            return false;
        }

        // Scheme hai? (http:, javascript:, data: ...)
        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $url, $m)) {
            return in_array(strtolower($m[1]), self::ALLOWED_SCHEMES, true);
        }

        // "//evil.com" (scheme ke baghair bahar ka link) relative nahi, par http hi hai: rakh lo.
        // Baqi: /path, path, ?q, #id: apni site ke
        return true;
    }
}
