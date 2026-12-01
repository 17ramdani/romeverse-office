<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Plan extends Model
{
    protected $fillable = ['command_id', 'summary', 'features', 'steps', 'estimate', 'estimate_tokens', 'status', 'feedback'];

    protected function casts(): array
    {
        return ['features' => 'array', 'steps' => 'array', 'estimate_tokens' => 'integer'];
    }

    public function command(): BelongsTo
    {
        return $this->belongsTo(Command::class);
    }
}
