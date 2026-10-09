<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;

/** Strips anything executable or network-reaching from an uploaded SVG. */
class SvgSanitizer
{
    private const BLOCKED_TAGS = ['script', 'foreignobject', 'iframe', 'object', 'embed', 'audio', 'video', 'canvas', 'applet', 'link', 'meta', 'base', 'form', 'input', 'animate', 'set', 'animatetransform', 'animatemotion', 'handler', 'listener'];

    /** @throws \InvalidArgumentException when the file is not a clean SVG document */
    public function sanitize(string $svg): string
    {
        if (preg_match('/<!(DOCTYPE|ENTITY)/i', $svg)) {
            throw new \InvalidArgumentException('SVG files with DOCTYPE/ENTITY declarations are not accepted.');
        }

        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument;
        $ok = $doc->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $ok || ! $doc->documentElement || strtolower($doc->documentElement->localName) !== 'svg') {
            throw new \InvalidArgumentException('This does not look like a valid SVG file.');
        }

        $xpath = new DOMXPath($doc);
        $remove = [];
        foreach ($xpath->query('//*') as $node) {
            /** @var DOMElement $node */
            if (in_array(strtolower($node->localName), self::BLOCKED_TAGS, true)) {
                $remove[] = $node;

                continue;
            }
            foreach (iterator_to_array($node->attributes) as $attr) {
                $name = strtolower($attr->name);
                $value = trim(preg_replace('/[\x00-\x20]+/', '', $attr->value));
                if (str_starts_with($name, 'on')) {
                    $node->removeAttributeNode($attr);
                } elseif (in_array($name, ['href', 'xlink:href', 'src'], true)) {
                    // only same-document references are allowed
                    if (! str_starts_with($value, '#') && ! preg_match('#^data:image/(png|jpeg|gif|webp);base64,#i', $value)) {
                        $node->removeAttributeNode($attr);
                    }
                } elseif ($name === 'style' && preg_match('/(javascript:|expression\(|@import|url\s*\(\s*[\'"]?(?!#))/i', $attr->value)) {
                    $node->removeAttributeNode($attr);
                }
            }
        }
        foreach ($remove as $node) {
            $node->parentNode?->removeChild($node);
        }

        return $doc->saveXML($doc->documentElement);
    }
}
