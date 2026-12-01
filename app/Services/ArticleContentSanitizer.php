<?php

namespace App\Services;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;

class ArticleContentSanitizer
{
    /** @var array<string, list<string>> */
    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading'],
    ];

    /** @var list<string> */
    private const ALLOWED_ELEMENTS = [
        'a', 'b', 'blockquote', 'br', 'div', 'em', 'figure', 'figcaption',
        'h2', 'h3', 'h4', 'h5', 'h6', 'i', 'img', 'li', 'ol', 'p',
        'span', 'strong', 'ul',
    ];

    /** @var list<string> */
    private const REMOVE_WITH_CONTENT = [
        'applet', 'audio', 'base', 'button', 'canvas', 'embed', 'form', 'frame',
        'frameset', 'iframe', 'input', 'link', 'math', 'meta', 'noscript',
        'object', 'option', 'script', 'select', 'source', 'style', 'svg',
        'template', 'textarea', 'video',
    ];

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorMode = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><html><body><div id="article-sanitizer-root">'.$html.'</div></body></html>',
            LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);

        if (! $loaded) {
            return '';
        }

        $root = $document->getElementById('article-sanitizer-root');

        if (! $root) {
            return '';
        }

        $this->sanitizeChildren($root);

        $sanitized = '';

        foreach ($root->childNodes as $child) {
            $sanitized .= $document->saveHTML($child);
        }

        return trim($sanitized);
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof DOMComment) {
                $node->parentNode?->removeChild($node);

                continue;
            }

            if (! $node instanceof DOMElement) {
                continue;
            }

            $name = strtolower($node->tagName);

            if (in_array($name, self::REMOVE_WITH_CONTENT, true)) {
                $node->parentNode?->removeChild($node);

                continue;
            }

            $this->sanitizeChildren($node);

            if (! in_array($name, self::ALLOWED_ELEMENTS, true)) {
                $this->unwrap($node);

                continue;
            }

            $allowedAttributes = self::ALLOWED_ATTRIBUTES[$name] ?? [];

            foreach (iterator_to_array($node->attributes) as $attribute) {
                if (! in_array(strtolower($attribute->name), $allowedAttributes, true)) {
                    $node->removeAttributeNode($attribute);
                }
            }

            if ($name === 'a') {
                $this->sanitizeLink($node);
            }

            if ($name === 'img') {
                $this->sanitizeImage($node);
            }
        }
    }

    private function sanitizeLink(DOMElement $link): void
    {
        if (! $this->isSafeUrl($link->getAttribute('href'), ['http', 'https', 'mailto', 'tel'])) {
            $link->removeAttribute('href');
        }

        if ($link->getAttribute('target') !== '_blank') {
            $link->removeAttribute('target');
            $link->removeAttribute('rel');

            return;
        }

        $link->setAttribute('rel', 'noopener noreferrer');
    }

    private function sanitizeImage(DOMElement $image): void
    {
        if (! $this->isSafeUrl($image->getAttribute('src'), ['http', 'https'])) {
            $image->parentNode?->removeChild($image);

            return;
        }

        foreach (['width', 'height'] as $dimension) {
            if ($image->hasAttribute($dimension)
                && ! preg_match('/^\d{1,4}$/', $image->getAttribute($dimension))) {
                $image->removeAttribute($dimension);
            }
        }

        $image->setAttribute('loading', 'lazy');
    }

    /**
     * @param  list<string>  $allowedSchemes
     */
    private function isSafeUrl(string $url, array $allowedSchemes): bool
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return false;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }

        if (str_starts_with($url, '#')) {
            return true;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return is_string($scheme) && in_array(strtolower($scheme), $allowedSchemes, true);
    }

    private function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;

        if (! $parent) {
            return;
        }

        while ($element->firstChild) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }
}
