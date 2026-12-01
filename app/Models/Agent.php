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

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** Tugas HQ yang sedang dikerjakan / dijeda, kalau ada. */
    public function currentTask(): ?Task
    {
        return $this->tasks()->with('command')->whereIn('status', ['running', 'quota_wait'])->latest('updated_at')->first();
    }

    public function tokensSince(\DateTimeInterface $from): int
    {
        return (int) TokenUsage::where('agent_id', $this->id)->where('created_at', '>=', $from)
            ->selectRaw('COALESCE(SUM(tokens_in + tokens_out), 0) as t')->value('t');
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
