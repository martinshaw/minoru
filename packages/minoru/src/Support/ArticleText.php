<?php

namespace Minoru\Laravel\Support;

class ArticleText
{
    public static function fromHtml(?string $html): string
    {
        $spaced = preg_replace('/<(\/p|\/div|\/h[1-6]|\/li|br\s*\/?)>/i', ' ', (string) $html) ?? (string) $html;
        $text = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return trim($text);
    }
}
