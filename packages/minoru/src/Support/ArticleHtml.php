<?php

namespace Minoru\Laravel\Support;

use Filament\Forms\Components\RichEditor\RichContentRenderer;

class ArticleHtml
{
    public static function toHtml(mixed $content): string
    {
        if (is_object($content)) {
            $content = json_decode(json_encode($content), true);
        }

        if (is_array($content)) {
            return RichContentRenderer::make($content)->toHtml();
        }

        return (string) $content;
    }
}
