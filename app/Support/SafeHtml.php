<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Cleans HTML from the admin rich-text editor: keeps only simple formatting tags, drops every attribute.
 * Content is printed unescaped on the website, so it must always pass through clean() before saving.
 */
class SafeHtml
{
    /** Tags the editor may produce; anything else is unwrapped (its text kept) or, for dangerous tags, removed. */
    public const ALLOWED = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li'];

    /** Tags removed together with their content. */
    private const DROPPED = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math', 'head', 'title', 'form', 'input', 'button', 'select', 'textarea'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div id="safe-html-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('safe-html-root');
        if (! $root) {
            return '';
        }
        self::cleanChildren($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $document->saveHTML($child);
        }

        return trim(preg_replace('~(<p>(\s|&nbsp;|<br>)*</p>\s*)+~u', '', $out) ?? '');
    }

    /**
     * Visible text of cleaned HTML, used to check the content is not empty.
     */
    public static function text(?string $html): string
    {
        return trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\u{A0}");
    }

    private static function cleanChildren(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, self::DROPPED, true)) {
                    $node->removeChild($child);

                    continue;
                }
                self::cleanChildren($child);
                if (! in_array($tag, self::ALLOWED, true)) {
                    // Keep the text of unknown tags (div, span, a...) but not the tag itself.
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);

                    continue;
                }
                while ($child->attributes->length > 0) {
                    $child->removeAttribute($child->attributes->item(0)->nodeName);
                }
            } elseif ($child->nodeType !== XML_TEXT_NODE) {
                $node->removeChild($child); // comments, processing instructions, CDATA
            }
        }
    }
}
