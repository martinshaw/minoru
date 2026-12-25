<?php

namespace Minoru\Laravel\Http\Requests;

class StoreFormResponseRequest extends FormResponseRequest
{
    protected function isUpdating(): bool
    {
        return false;
    }
}
