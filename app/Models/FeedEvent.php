<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['actor', 'message', 'room', 'source', 'command_id', 'task_id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function command(): BelongsTo
    {
        return $this->belongsTo(Command::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
