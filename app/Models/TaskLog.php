<?php

namespace App\Models;

use App\Support\Hq;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['task_id', 'kind', 'message'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function kindMeta(): array
    {
        return Hq::LOG[$this->kind] ?? Hq::LOG['info'];
    }
}
