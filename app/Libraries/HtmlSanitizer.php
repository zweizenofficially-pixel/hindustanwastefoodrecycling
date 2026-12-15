<?php

namespace App\Libraries;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allowlist sanitizer for admin-written rich text (blog posts). Unknown tags are unwrapped
 * (their text kept); script/style/iframe and similar are dropped with their content; every
 * attribute not listed is removed; links and images must use safe URLs.
 */
class HtmlSanitizer
{
    private const TAGS = [
        'p' => [], 'br' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'hr' => [],
        'a' => ['href', 'title'], 'img' => ['src', 'alt', 'width', 'height'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
    ];

    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'link', 'meta', 'base', 'template', 'noscript'];

    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument();
        $old = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($old);

        $root = $doc->getElementById('__root');
        if ($root === null) {
            return '';
        }
        self::walk($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);

                continue;
            }
            self::walk($child);
            if (! array_key_exists($tag, self::TAGS)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                if (! in_array($name, self::TAGS[$tag], true)
                    || (in_array($name, ['href', 'src'], true) && ! self::safeUrl($attr->value, $name === 'src'))
                    || (in_array($name, ['width', 'height'], true) && ! ctype_digit($attr->value))) {
                    $child->removeAttribute($attr->name);
                }
            }
            if ($tag === 'a' && $child->hasAttribute('href') && preg_match('#^https?://#i', $child->getAttribute('href'))
                && ! str_starts_with($child->getAttribute('href'), rtrim(base_url(), '/'))) {
                $child->setAttribute('rel', 'noopener nofollow');
            }
            if ($tag === 'img') {
                if (! $child->hasAttribute('src')) {
                    $node->removeChild($child);

                    continue;
                }
                $child->setAttribute('loading', 'lazy');
            }
        }
    }

    private static function safeUrl(string $url, bool $image): bool
    {
        $url = trim(preg_replace('/[\x00-\x20]+/', '', $url));
        if ($url === '' || str_starts_with($url, '//')) {
            return false;
        }
        if (preg_match('#^https?://#i', $url) || str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return true;
        }
        if (! $image && preg_match('#^(mailto|tel):#i', $url)) {
            return true;
        }

        return ! preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url); // relative path, no scheme
    }
}
