<?php

namespace Minoru\Laravel\Forms;

final class EditableValue
{
    public function __construct(
        public readonly string $type,
        public readonly mixed $default = null,
    ) {}
}
