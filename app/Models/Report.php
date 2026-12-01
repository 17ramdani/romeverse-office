<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $fillable = ['type', 'date', 'command_id', 'title', 'body', 'stats'];

    protected function casts(): array
    {
        return ['date' => 'date', 'stats' => 'array'];
    }

    public function command(): BelongsTo
    {
        return $this->belongsTo(Command::class);
    }
}
