<?php

namespace Minoru\Laravel\Forms;

final class SchemaField
{
    /**
     * @param  list<string>  $rules
     * @param  array<string, string>|null  $options
     */
    public function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly string $label,
        public readonly bool $required,
        public readonly array $rules,
        public readonly ?array $options = null,
        public readonly ?array $acceptedFileTypes = null,
        public readonly ?int $maxSizeKb = null,
        public readonly bool $multiple = false,
    ) {}

    public function isFile(): bool
    {
        return $this->type === 'file';
    }
}
