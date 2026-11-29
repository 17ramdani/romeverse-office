<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agent extends Model
{
    protected $fillable = ['slug', 'name', 'role', 'short_role', 'gender', 'color', 'appearance', 'job', 'room_id', 'pos_x', 'pos_z', 'status', 'task', 'task_type', 'last_seen_at'];

    protected function casts(): array
    {
        return [
            'pos_x' => 'float',
            'pos_z' => 'float',
            'appearance' => 'array',
            'job' => 'array',
            'last_seen_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(AgentActivity::class)->latest();
    }

    public function toScene(): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'role' => $this->role,
            'short_role' => $this->short_role,
            'gender' => $this->gender,
            'color' => $this->color,
            'look' => $this->appearance,
            'room' => $this->room?->key,
            'x' => $this->pos_x,
            'z' => $this->pos_z,
            'status' => $this->status,
            'task' => $this->task,
            'task_type' => $this->task_type,
            'job' => $this->job,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
