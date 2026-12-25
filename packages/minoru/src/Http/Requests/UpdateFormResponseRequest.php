<?php

namespace Minoru\Laravel\Http\Requests;

class UpdateFormResponseRequest extends FormResponseRequest
{
    protected function isUpdating(): bool
    {
        return true;
    }
}
