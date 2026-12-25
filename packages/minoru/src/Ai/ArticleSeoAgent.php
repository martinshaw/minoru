<?php

namespace Minoru\Laravel\Ai;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

class ArticleSeoAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    public function instructions(): string
    {
        return 'Write SEO metadata for an article. Return a concise title, a description under 160 characters, and comma-separated keywords drawn from the article name and text.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required(),
            'description' => $schema->string()->required(),
            'keywords' => $schema->string()->required(),
        ];
    }
}
