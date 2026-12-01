<?php

namespace App\Models;

use App\Support\Hq;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $fillable = [
        'command_id', 'plan_id', 'agent_id', 'position', 'title', 'brief', 'task_type', 'estimate_minutes', 'status',
        'attempts', 'started_at', 'finished_at', 'resume_at', 'result_url', 'files', 'tests', 'summary', 'tokens_in', 'tokens_out',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime', 'finished_at' => 'datetime', 'resume_at' => 'datetime',
            'files' => 'array', 'tests' => 'array',
        ];
    }

    public function command(): BelongsTo
    {
        return $this->belongsTo(Command::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TaskLog::class)->orderBy('id');
    }

    public function badge(): array
    {
        return Hq::badge(Hq::TASK, $this->status);
    }

    public function typeLabel(): string
    {
        return config("jobdesk.task_types.{$this->task_type}", $this->task_type);
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['running', 'quota_wait'], true);
    }

    /** "18 mnt berjalan", "dijeda 12 mnt", "est. 30 mnt", "22 mnt". */
    public function durationLabel(): string
    {
        $mins = fn ($a, $b) => max(1, (int) round($a->diffInSeconds($b) / 60));

        return match ($this->status) {
            'running' => $this->started_at ? $mins($this->started_at, now()).' mnt berjalan' : 'baru mulai',
            'quota_wait' => $this->resume_at ? 'lanjut ±'.$this->resume_at->timezone(config('office.timezone'))->format('H:i') : 'menunggu kuota',
            'queued' => $this->estimate_minutes ? "est. {$this->estimate_minutes} mnt" : 'antre',
            default => $this->started_at && $this->finished_at ? $mins($this->started_at, $this->finished_at).' mnt' : '—',
        };
    }

    /** Perkiraan progres untuk kartu agent (0–100). */
    public function progressPct(): int
    {
        if ($this->status === 'done') {
            return 100;
        }
        if (! $this->started_at || ! $this->estimate_minutes) {
            return $this->status === 'running' ? 10 : 0;
        }
        $pct = $this->started_at->diffInSeconds(now()) / ($this->estimate_minutes * 60) * 100;

        return (int) min(95, max(5, $pct));
    }

    public function tokensTotal(): int
    {
        return (int) $this->tokens_in + (int) $this->tokens_out;
    }
}
