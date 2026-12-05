<?php

declare(strict_types=1);

namespace App\Containers\NotesSection\Note\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Keeps the markup Quasar QEditor produces and drops scripts, event handlers,
 * and unsafe URLs. Stored HTML is rendered later, so sanitizing on write is
 * the boundary that makes a WYSIWYG field safe.
 */
final class WysiwygHtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'a', 'b', 'blockquote', 'br', 'code', 'div', 'em', 'font',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'i', 'img', 'li',
        'ol', 'p', 'pre', 's', 'span', 'strike', 'strong', 'sub', 'sup',
        'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr', 'u', 'ul',
    ];

    private const DROPPED_TAGS = [
        'applet', 'audio', 'base', 'button', 'embed', 'form', 'frame', 'frameset',
        'iframe', 'input', 'link', 'math', 'meta', 'noscript', 'object', 'script',
        'select', 'source', 'style', 'svg', 'textarea', 'video',
    ];

    /**
     * @var array<string, list<string>>
     */
    private const ATTRIBUTES = [
        'a' => ['href', 'target'],
        'font' => ['color', 'face', 'size'],
        'img' => ['alt', 'data-gallery-id', 'height', 'src', 'width'],
    ];

    /**
     * @var list<string>
     */
    private const CALLOUT_CLASSES = [
        'note-callout',
        'note-callout--red',
        'note-callout--yellow',
        'note-callout--green',
        'note-callout--blue',
        'note-callout__mark',
        'note-table',
    ];

    /**
     * Keep in sync with client/src/utils/Notes/noteCode.ts.
     *
     * @var list<string>
     */
    private const CODE_LANGUAGES = [
        'php',
        'javascript',
        'vue',
        'typescript',
        'go',
        'bash',
        'csharp',
        'cpp',
    ];

    /**
     * @var array<string, string>
     */
    private const FONT_FACES = [
        'arial' => 'Arial',
        'arial black' => 'Arial Black',
        'comic sans ms' => 'Comic Sans MS',
        'courier new' => 'Courier New',
        'impact' => 'Impact',
        'lucida grande' => 'Lucida Grande',
        'times new roman' => 'Times New Roman',
        'verdana' => 'Verdana',
        'serif' => 'serif',
        'sans-serif' => 'sans-serif',
        'monospace' => 'monospace',
    ];

    public function sanitize(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        if (trim($html) === '') {
            return '';
        }

        $document = new DOMDocument;
        $internalErrors = libxml_use_internal_errors(true);

        $document->loadHTML(
            '<?xml encoding="UTF-8"><body>'.$html.'</body>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors($internalErrors);

        $body = $document->getElementsByTagName('body')->item(0);
        if (! $body instanceof DOMElement) {
            return '';
        }

        $this->sanitizeChildren($body);

        $clean = '';
        foreach ($body->childNodes as $child) {
            $clean .= $document->saveHTML($child);
        }

        return trim($clean);
    }

    private function sanitizeChildren(DOMElement $element): void
    {
        $children = [];
        foreach ($element->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $this->sanitizeElement($child);

                continue;
            }

            if (! $child instanceof DOMText) {
                $child->parentNode?->removeChild($child);
            }
        }
    }

    private function sanitizeElement(DOMElement $element): void
    {
        $tag = strtolower($element->nodeName);

        if (in_array($tag, self::DROPPED_TAGS, true)) {
            $element->parentNode?->removeChild($element);

            return;
        }

        $this->sanitizeChildren($element);

        if (! in_array($tag, self::ALLOWED_TAGS, true)) {
            $this->unwrap($element);

            return;
        }

        $this->filterAttributes($element, $tag);

        if ($tag === 'a' && ! $element->hasAttribute('href')) {
            $this->unwrap($element);

            return;
        }

        if ($tag === 'img' && ! $element->hasAttribute('src')) {
            $element->parentNode?->removeChild($element);
        }
    }

    private function filterAttributes(DOMElement $element, string $tag): void
    {
        $allowed = self::ATTRIBUTES[$tag] ?? [];
        $allowed[] = 'style';
        $allowed[] = 'class';

        $remove = [];
        foreach ($element->attributes ?? [] as $attribute) {
            $name = strtolower($attribute->nodeName);
            if (! in_array($name, $allowed, true)) {
                $remove[] = $attribute->nodeName;

                continue;
            }

            $value = $this->sanitizeAttribute($tag, $name, (string) $attribute->nodeValue);
            if ($value === null) {
                $remove[] = $attribute->nodeName;

                continue;
            }

            if ($value !== $attribute->nodeValue) {
                $element->setAttribute($name, $value);
            }
        }

        foreach ($remove as $name) {
            $element->removeAttribute($name);
        }

        if ($tag === 'a' && strtolower($element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private function sanitizeAttribute(string $tag, string $name, string $value): ?string
    {
        return match ($name) {
            'href' => $this->safeUrl($value, allowMailto: true),
            'src' => $this->safeUrl($this->stripGalleryAccessToken($value), allowMailto: false),
            'target' => in_array(strtolower(trim($value)), ['_blank', '_self'], true)
                ? strtolower(trim($value))
                : null,
            'alt' => $this->plainText($value, 500),
            'style' => $this->safeStyle($value, $tag),
            'class' => $this->safeClass($value),
            'color' => $this->safeColor($value),
            'face' => self::FONT_FACES[strtolower(trim($value))] ?? null,
            'size' => preg_match('/^[1-7]$/', trim($value)) === 1 ? trim($value) : null,
            'width', 'height' => $this->pixelAttribute($value),
            'data-gallery-id' => $this->galleryImageId($value),
            default => null,
        };
    }

    private function stripGalleryAccessToken(string $url): string
    {
        if (! str_contains($url, '/api/v1/gallery/') || ! str_contains($url, 'access_token=')) {
            return $url;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return $url;
        }

        $query = [];
        parse_str((string) ($parts['query'] ?? ''), $query);
        unset($query['access_token']);

        $stored = '';
        if (isset($parts['scheme'])) {
            $stored .= $parts['scheme'].'://';
        }
        if (isset($parts['host'])) {
            $stored .= $parts['host'];
        }
        if (isset($parts['port'])) {
            $stored .= ':'.$parts['port'];
        }
        $stored .= $parts['path'] ?? '';
        if ($query !== []) {
            $stored .= '?'.http_build_query($query);
        }
        if (isset($parts['fragment'])) {
            $stored .= '#'.$parts['fragment'];
        }

        return $stored;
    }

    private function safeUrl(string $url, bool $allowMailto): ?string
    {
        $url = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', $url));

        if ($url === '' || preg_match('/\s/', $url) === 1 || strlen($url) > 2048) {
            return null;
        }

        $relative = str_starts_with($url, '#')
            || (str_starts_with($url, '/') && ! str_starts_with($url, '//'))
            || str_starts_with($url, '?');

        if ($relative) {
            if (! $allowMailto && (str_starts_with($url, '#') || str_starts_with($url, '?'))) {
                return null;
            }

            return $url;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (! is_string($scheme)) {
            return null;
        }

        $scheme = strtolower($scheme);
        $allowed = $allowMailto ? ['http', 'https', 'mailto'] : ['http', 'https'];

        return in_array($scheme, $allowed, true) ? $url : null;
    }

    private function safeStyle(string $style, string $tag): ?string
    {
        $kept = [];

        foreach (explode(';', $style) as $declaration) {
            if (! str_contains($declaration, ':')) {
                continue;
            }

            [$property, $value] = array_map('trim', explode(':', $declaration, 2));
            $property = strtolower($property);
            $normalized = strtolower($value);

            if ($property === 'text-align' && in_array($normalized, ['left', 'center', 'right', 'justify'], true)) {
                $kept[] = 'text-align: '.$normalized;

                continue;
            }

            if (in_array($property, ['color', 'background-color'], true)) {
                $color = $this->safeColor($value);
                if ($color !== null) {
                    $kept[] = $property.': '.$color;
                }

                continue;
            }

            if ($tag === 'img' && in_array($property, ['width', 'height'], true)) {
                $pixels = $this->pixelDeclaration($normalized);
                if ($pixels !== null) {
                    $kept[] = $property.': '.$pixels;
                }
            }
        }

        return $kept === [] ? null : implode('; ', $kept);
    }

    private function galleryImageId(string $value): ?string
    {
        $value = trim($value);

        if (preg_match('/^\d{1,20}$/', $value) === 1) {
            return $value;
        }

        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1) {
            return strtolower($value);
        }

        return null;
    }

    private function pixelAttribute(string $value): ?string
    {
        $number = $this->pixel($value);

        return $number === null ? null : (string) $number;
    }

    private function pixelDeclaration(string $value): ?string
    {
        if (preg_match('/^(\d{1,4})px$/', $value, $matches) !== 1) {
            return null;
        }

        $number = $this->pixel($matches[1]);

        return $number === null ? null : $number.'px';
    }

    private function pixel(string $value): ?int
    {
        $value = trim($value);
        if (preg_match('/^\d{1,4}$/', $value) !== 1) {
            return null;
        }

        $number = (int) $value;

        return $number >= 1 ? $number : null;
    }

    private function safeClass(string $value): ?string
    {
        $tokens = preg_split('/\s+/', trim($value)) ?: [];
        $kept = [];

        foreach ($tokens as $token) {
            if (in_array($token, self::CALLOUT_CLASSES, true) || $this->isCodeClass($token)) {
                $kept[$token] = $token;
            }
        }

        return $kept === [] ? null : implode(' ', $kept);
    }

    private function isCodeClass(string $token): bool
    {
        if ($token === 'note-code') {
            return true;
        }

        if (! str_starts_with($token, 'language-')) {
            return false;
        }

        return in_array(substr($token, strlen('language-')), self::CODE_LANGUAGES, true);
    }

    private function safeColor(string $value): ?string
    {
        $value = strtolower(trim($value));

        if (preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/', $value) === 1) {
            return $value;
        }

        if (preg_match('/^rgba?\(\s*(?:\d{1,3}\s*,\s*){2}\d{1,3}(?:\s*,\s*(?:0|1|0?\.\d+))?\s*\)$/', $value) === 1) {
            return $value;
        }

        return null;
    }

    private function plainText(string $value, int $maxLength): ?string
    {
        $value = trim(strip_tags($value));
        if ($value === '') {
            return null;
        }

        return mb_substr($value, 0, $maxLength);
    }

    private function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;
        if (! $parent instanceof DOMNode) {
            return;
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }
}
