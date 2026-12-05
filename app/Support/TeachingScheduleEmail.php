<?php

namespace App\Support;

class TeachingScheduleEmail
{
    public static function sanitize(string $html): string
    {
        $document = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $render = function ($node) use (&$render): string {
            if ($node instanceof \DOMText) return htmlspecialchars($node->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            if (! $node instanceof \DOMElement) return '';
            $tag = strtolower($node->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'svg', 'math', 'template'], true)) return '';
            $children = '';
            foreach ($node->childNodes as $child) $children .= $render($child);
            if (! in_array($tag, ['p','div','br','hr','strong','b','em','i','u','s','ul','ol','li','blockquote','span','font','a'], true)) return $children;
            $styles = [];
            $style = $node->getAttribute('style');
            if ($tag === 'font') $style .= ';color:'.$node->getAttribute('color');
            foreach (explode(';', $style) as $declaration) {
                $pair = explode(':', $declaration, 2);
                if (count($pair) !== 2) continue;
                [$property, $value] = array_map('trim', $pair);
                $property = strtolower($property);
                $valid = match ($property) {
                    'color', 'background-color' => preg_match('/^(#[a-f0-9]{3,8}|[a-z]+|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\))$/i', $value),
                    'text-align' => in_array($value, ['left','center','right','justify'], true),
                    'font-weight' => in_array($value, ['normal','bold','400','600','700'], true),
                    'font-style' => in_array($value, ['normal','italic'], true),
                    'text-decoration' => in_array($value, ['underline','line-through','none'], true),
                    default => false,
                };
                if ($valid) $styles[$property] = $property.':'.$value;
            }
            $attributes = $styles ? ' style="'.e(implode(';', $styles)).'"' : '';
            if ($tag === 'a') {
                $url = trim($node->getAttribute('href'));
                if (preg_match('#^(https?://|mailto:)#i', $url)) $attributes .= ' href="'.e($url).'"';
            }
            if ($tag === 'font') $tag = 'span';
            return '<'.$tag.$attributes.'>'.(in_array($tag, ['br', 'hr'], true) ? '' : $children.'</'.$tag.'>');
        };
        $result = '';
        foreach ($document->getElementsByTagName('body')->item(0)?->childNodes ?? [] as $node) $result .= $render($node);
        return trim($result);
    }
}
