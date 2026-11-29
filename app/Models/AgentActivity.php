<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentActivity extends Model
{
    protected $fillable = ['agent_id', 'room_id', 'status', 'task', 'task_type', 'source'];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
