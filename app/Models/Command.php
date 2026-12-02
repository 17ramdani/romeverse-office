<?php

namespace App\Models;

use App\Support\Hq;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Command extends Model
{
    protected $fillable = ['title', 'slug', 'project_type', 'preview_url', 'repo_url', 'fix_rounds', 'body', 'status', 'source', 'feedback', 'approved_at', 'finished_at'];

    public const PROJECT_TYPES = ['static' => 'Web statis', 'php' => 'PHP + SQLite'];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class)->latest('id');
    }

    /** Rencana terbaru (yang sedang berlaku). */
    public function plan(): HasOne
    {
        return $this->hasOne(Plan::class)->latestOfMany();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('position');
    }

    public function badge(): array
    {
        return Hq::badge(Hq::COMMAND, $this->status);
    }

    /** "3/5 tugas" dan persentase selesai. */
    public function progress(): array
    {
        $tasks = $this->relationLoaded('tasks') ? $this->tasks : $this->tasks()->get();
        $total = $tasks->count();
        $done = $tasks->where('status', 'done')->count();

        return [
            'done' => $done,
            'total' => $total,
            'pct' => $total ? (int) round($done / $total * 100) : 0,
            'label' => $total ? "{$done}/{$total} tugas" : ($this->status === 'waiting' ? 'rencana siap' : '—'),
        ];
    }

    /** Slug agent yang terlibat (untuk avatar kecil di tabel). */
    public function team(): array
    {
        $slugs = ['peter'];
        $plan = $this->relationLoaded('plan') ? $this->plan : $this->plan()->first();
        foreach ($plan?->steps ?? [] as $s) {
            $slugs[] = $s['agent'] ?? null;
        }

        return array_values(array_unique(array_filter($slugs)));
    }

    /** Kalimat singkat di bawah judul (kolom "Perintah"). */
    public function note(): string
    {
        return match ($this->status) {
            'draft' => $this->feedback ? 'Peter menyusun ulang rencana' : 'Peter menyusun rencana',
            'waiting' => 'Peter menunggu keputusanmu',
            'working' => $this->currentTaskNote() ?? 'Tim sedang bekerja',
            'qa' => 'Natt menjalankan tes',
            'done' => $this->approved_at && $this->finished_at
                ? 'Selesai dalam '.$this->approved_at->diffForHumans($this->finished_at, true)
                : 'Selesai',
            'rejected' => 'Kamu menolak rencana',
            'stopped' => 'Kamu menghentikan perintah ini',
            default => '',
        };
    }

    private function currentTaskNote(): ?string
    {
        $t = $this->tasks()->with('agent')->whereIn('status', ['running', 'quota_wait'])->first();
        if (! $t) {
            return null;
        }

        return $t->status === 'quota_wait' ? "{$t->agent->name} menunggu kuota" : "{$t->agent->name}: {$t->title}";
    }
}
