<?php
declare(strict_types=1);

namespace App\Core;

final class Str
{
    public static function slug(string $text): string
    {
        $text = function_exists('transliterator_transliterate') ? (transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text) ?: strtolower($text)) : strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        return trim($text, '-') ?: 'item';
    }

    public static function excerpt(?string $html, int $len = 155): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $html)) ?? '');
        if (mb_strlen($text) <= $len) {
            return $text;
        }
        $cut = mb_substr($text, 0, $len);
        $space = mb_strrpos($cut, ' ');
        return rtrim($space ? mb_substr($cut, 0, $space) : $cut, ' ,.;:') . '…';
    }

    private const ALLOWED_TAGS = ['h2', 'h3', 'h4', 'p', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'a', 'br', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td'];

    /**
     * Allowlist sanitizer for admin-written HTML (services, case studies, guides).
     * Parses with DOMDocument: unknown tags are unwrapped (text kept), every attribute is
     * dropped except a safe href on <a>; links get rel="noopener".
     */
    public static function cleanHtml(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('__root') ?? $doc->documentElement;
        if (!$root) {
            return '';
        }
        self::cleanNode($root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }
        return trim($out);
    }

    private static function cleanNode(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'form', 'input', 'button', 'textarea', 'select'], true)) {
                    $node->removeChild($child); // drop entirely, including content
                    continue;
                }
                self::cleanNode($child);
                if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child); // unwrap, keep text
                    }
                    $node->removeChild($child);
                    continue;
                }
                $href = $tag === 'a' ? trim((string) $child->getAttribute('href')) : '';
                foreach (iterator_to_array($child->attributes) as $attr) {
                    $child->removeAttribute($attr->nodeName);
                }
                if ($tag === 'a') {
                    // decoded by the parser already, so entity tricks are gone; allow only safe schemes
                    $clean = preg_replace('/[\x00-\x20]+/', '', $href) ?? '';
                    if (preg_match('#^(https?://|mailto:|tel:|/(?!/)|\#)#i', $clean)) {
                        $child->setAttribute('href', $href);
                        if (preg_match('#^https?://#i', $clean)) {
                            $child->setAttribute('rel', 'noopener');
                        }
                    }
                }
            } elseif ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction) {
                $node->removeChild($child);
            }
        }
    }

    public static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text) ?: [])));
    }
}
