<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TokenUsage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['agent_id', 'task_id', 'tokens_in', 'tokens_out'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
