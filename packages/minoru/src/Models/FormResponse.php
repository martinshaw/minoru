<?php

namespace Minoru\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FormResponse extends Model
{
    use SoftDeletes;

    protected $table = 'minoru_form_responses';

    protected $fillable = [
        'form_name',
        'data',
        'user_id',
        'ip_address',
        'user_agent',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_name', 'name');
    }

    public function field(string $name): mixed
    {
        return data_get($this->data, $name);
    }
}
