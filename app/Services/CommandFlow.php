<?php

namespace App\Services;

use App\Actions\UpdateAgent;
use App\Models\Agent;
use App\Models\Command;
use App\Models\Report;
use App\Models\Task;
use App\Models\TaskLog;
use App\Models\TokenUsage;
use App\Support\Hq;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Alur kerja HQ:
 *
 *   Rome: perintah ──► Peter: rencana ──► Rome: setujui / ubah / tolak
 *                                            │
 *                          tugas per agent (antre, berurutan) ──► runner (Fase 2)
 *                          start → log → selesai / gagal / menunggu kuota
 *                                            │
 *                          semua selesai ──► perintah Selesai + laporan + Telegram
 *
 * Setiap langkah juga menggerakkan agent di kantor 3D (UpdateAgent),
 * menulis feed, dan mengirim notifikasi Telegram bila diaktifkan.
 */
class CommandFlow
{
    public function __construct(
        private UpdateAgent $move,
        private JobDesk $jobs,
        private Telegram $telegram,
    ) {}

    // ------------------------------------------------------------------ Rome

    public function create(string $body, string $source = 'web'): Command
    {
        $body = trim($body);
        $first = Str::of($body)->before("\n")->trim()->toString();
        $title = Str::limit($first !== '' ? $first : $body, 70, '…');

        $command = Command::create(['title' => $title, 'body' => $body, 'status' => 'draft', 'source' => $source]);
        $slug = Str::slug(Str::limit($first !== '' ? $first : $body, 40, ''));
        $command->update(['slug' => $command->id.'-'.($slug !== '' ? $slug : 'proyek')]);

        Feed::log('rome', "memberi perintah: “{$title}” — Peter menyusun rencana", ['source' => $source, 'command_id' => $command->id]);
        $this->agent('peter', ['room' => 'meeting', 'status' => 'meeting', 'task' => "Menyusun rencana: {$title}", 'task_type' => 'planning'], $source);

        return $command;
    }

    /** Peter (runner) mengirim rencana. $data: summary, project_type, features[], estimate, estimate_tokens, steps[{agent,task_type,title,detail,estimate_minutes}] */
    public function storePlan(Command $command, array $data, string $source = 'api'): Command
    {
        if (! in_array($command->status, ['draft', 'waiting'], true)) {
            throw ValidationException::withMessages(['command' => 'Rencana hanya bisa dikirim untuk perintah berstatus draf.']);
        }
        $this->ensureSlug($command);

        $steps = [];
        foreach (array_values($data['steps'] ?? []) as $i => $s) {
            $agent = Agent::where('slug', $s['agent'] ?? '')->first();
            if (! $agent) {
                throw ValidationException::withMessages(["steps.$i.agent" => 'Agent tidak dikenal: '.($s['agent'] ?? '?')]);
            }
            if (! $this->jobs->allows($agent, $s['task_type'] ?? '')) {
                throw ValidationException::withMessages(["steps.$i.task_type" => $this->jobs->rejectionMessage($agent, $s['task_type'] ?? '?')]);
            }
            $steps[] = [
                'agent' => $agent->slug,
                'task_type' => $s['task_type'],
                'title' => Str::limit($s['title'] ?? 'Tugas', 120, '…'),
                'detail' => isset($s['detail']) ? Str::limit((string) $s['detail'], 2000, '…') : null,
                'estimate_minutes' => isset($s['estimate_minutes']) ? (int) $s['estimate_minutes'] : null,
            ];
        }
        if (! $steps) {
            throw ValidationException::withMessages(['steps' => 'Rencana harus berisi minimal satu tugas.']);
        }

        return DB::transaction(function () use ($command, $data, $steps, $source) {
            $command->plans()->where('status', 'pending')->update(['status' => 'revise']);
            $plan = $command->plans()->create([
                'summary' => $data['summary'] ?? '',
                'features' => array_values($data['features'] ?? []),
                'steps' => $steps,
                'estimate' => $data['estimate'] ?? null,
                'estimate_tokens' => $data['estimate_tokens'] ?? null,
                'status' => 'pending',
            ]);
            $type = $data['project_type'] ?? $command->project_type ?? 'static';
            $command->update([
                'status' => 'waiting', 'feedback' => null,
                'project_type' => array_key_exists($type, Command::PROJECT_TYPES) ? $type : 'static',
            ]);

            Feed::log('peter', "mengirim rencana “{$command->title}” untuk disetujui", ['source' => $source, 'command_id' => $command->id]);
            $this->agent('peter', ['room' => 'work', 'status' => 'idle', 'task' => "Menunggu persetujuan: {$command->title}", 'task_type' => 'planning'], $source);

            $lines = collect($steps)->map(fn ($s, $i) => ($i + 1).'. '.ucfirst($s['agent']).' — '.$s['title'])->join("\n");
            $this->telegram->notify('plan', "📋 Rencana dari Peter #{$command->id}\n<b>".e($command->title)."</b> · ".Command::PROJECT_TYPES[$command->project_type]."\n\n".e($plan->summary)."\n\n".e($lines)
                .($plan->estimate ? "\n\nPerkiraan kuota: ".e($plan->estimate) : '')
                ."\n\nBalas <code>/setuju {$command->id}</code> atau <code>/tolak {$command->id} alasan</code> (ketuk untuk menyalin)");

            return $command->refresh();
        });
    }

    public function approve(Command $command, string $source = 'web'): Command
    {
        $plan = $command->plan;
        $this->ensureSlug($command);
        if ($command->status !== 'waiting' || ! $plan || $plan->status !== 'pending') {
            throw ValidationException::withMessages(['command' => 'Tidak ada rencana yang menunggu persetujuan.']);
        }

        return DB::transaction(function () use ($command, $plan, $source) {
            $plan->update(['status' => 'approved']);
            $command->update([
                'status' => 'working', 'approved_at' => now(), 'feedback' => null,
                'preview_url' => config('office.preview_url').'/'.$command->slug.'/',
            ]);

            foreach ($plan->steps as $i => $s) {
                $command->tasks()->create([
                    'plan_id' => $plan->id,
                    'agent_id' => Agent::where('slug', $s['agent'])->value('id'),
                    'position' => $i + 1,
                    'title' => $s['title'],
                    'brief' => $s['detail'] ?? null,
                    'task_type' => $s['task_type'],
                    'estimate_minutes' => $s['estimate_minutes'] ?? null,
                    'status' => 'queued',
                ]);
            }

            Feed::log('rome', "menyetujui “{$command->title}”", ['source' => $source, 'command_id' => $command->id]);
            $this->agent('peter', ['room' => 'work', 'status' => 'working', 'task' => "Memantau: {$command->title}", 'task_type' => 'coordination'], $source);

            return $command->refresh();
        });
    }

    public function reject(Command $command, ?string $reason = null, string $source = 'web'): Command
    {
        if (! in_array($command->status, ['draft', 'waiting'], true)) {
            throw ValidationException::withMessages(['command' => 'Perintah ini sudah berjalan; pakai Hentikan.']);
        }
        $command->plan?->update(['status' => 'rejected', 'feedback' => $reason]);
        $command->update(['status' => 'rejected', 'feedback' => $reason]);

        Feed::log('rome', "menolak rencana “{$command->title}”", ['source' => $source, 'command_id' => $command->id]);
        $this->agent('peter', ['status' => 'idle', 'task' => null], $source);

        return $command->refresh();
    }

    public function requestChanges(Command $command, string $feedback, string $source = 'web'): Command
    {
        if ($command->status !== 'waiting') {
            throw ValidationException::withMessages(['command' => 'Hanya rencana yang menunggu persetujuan yang bisa diubah.']);
        }
        $command->plan?->update(['status' => 'revise', 'feedback' => $feedback]);
        $command->update(['status' => 'draft', 'feedback' => $feedback]);

        Feed::log('rome', "meminta Peter mengubah rencana “{$command->title}”", ['source' => $source, 'command_id' => $command->id]);
        $this->agent('peter', ['room' => 'meeting', 'status' => 'meeting', 'task' => "Menyusun ulang rencana: {$command->title}", 'task_type' => 'planning'], $source);

        return $command->refresh();
    }

    public function stopTask(Task $task, string $source = 'web'): Task
    {
        if (in_array($task->status, ['done', 'stopped'], true)) {
            return $task;
        }

        return DB::transaction(function () use ($task, $source) {
            $command = $task->command;
            $command->tasks()->whereIn('status', ['queued', 'running', 'quota_wait', 'qa'])
                ->update(['status' => 'stopped', 'finished_at' => now()]);
            $command->update(['status' => 'stopped']);
            TaskLog::create(['task_id' => $task->id, 'kind' => 'fail', 'message' => 'Dihentikan oleh Rome dari '.($source === 'telegram' ? 'Telegram' : 'HQ')]);

            Feed::log('rome', "menghentikan “{$task->title}” ({$command->title})", ['source' => $source, 'command_id' => $command->id, 'task_id' => $task->id]);
            $this->agent($task->agent->slug, ['room' => 'lounge', 'task' => null], $source);

            return $task->refresh();
        });
    }

    public function retryTask(Task $task, string $source = 'web'): Task
    {
        return DB::transaction(function () use ($task, $source) {
            $command = $task->command;
            $task->update(['status' => 'queued', 'finished_at' => null, 'resume_at' => null]);
            // Tugas lain yang ikut terhenti dan belum pernah dimulai ikut diantrekan lagi.
            $command->tasks()->where('status', 'stopped')->whereNull('started_at')->update(['status' => 'queued', 'finished_at' => null]);
            if (in_array($command->status, ['stopped', 'done'], true)) {
                $command->update(['status' => 'working', 'finished_at' => null]);
            }
            TaskLog::create(['task_id' => $task->id, 'kind' => 'think', 'message' => 'Diulang oleh Rome — mulai dari langkah 1']);
            Feed::log('rome', "mengulang tugas “{$task->title}”", ['source' => $source, 'command_id' => $command->id, 'task_id' => $task->id]);

            return $task->refresh();
        });
    }

    // ---------------------------------------------------------------- Runner

    /**
     * Tugas berikutnya untuk dikerjakan. Satu tugas sekaligus (hemat kuota),
     * berurutan per perintah. Tugas yang menunggu kuota dan sudah lewat waktunya didahulukan.
     */
    public function nextTask(): ?Task
    {
        if (Task::where('status', 'running')->exists()) {
            return null;
        }

        $resumable = Task::where('status', 'quota_wait')->where(fn ($q) => $q->whereNull('resume_at')->orWhere('resume_at', '<=', now()))
            ->orderBy('resume_at')->first();
        if ($resumable) {
            return $resumable->load('agent', 'command');
        }
        if (Task::where('status', 'quota_wait')->exists()) {
            return null; // kuota belum reset: jangan mulai tugas lain
        }

        $commands = Command::whereIn('status', ['working', 'qa'])->orderBy('approved_at')->get();
        foreach ($commands as $command) {
            $task = $command->tasks()->where('status', 'queued')->orderBy('position')->first();
            if (! $task) {
                continue;
            }
            $blocked = $command->tasks()->where('position', '<', $task->position)->where('status', '!=', 'done')->exists();
            if (! $blocked) {
                return $task->load('agent', 'command');
            }
        }

        return null;
    }

    public function startTask(Task $task, string $source = 'api'): Task
    {
        $task->update([
            'status' => 'running',
            'attempts' => $task->attempts + 1,
            'started_at' => $task->status === 'quota_wait' && $task->started_at ? $task->started_at : now(),
            'resume_at' => null,
        ]);
        $command = $task->command;
        if (in_array($task->task_type, Hq::QA_TYPES, true) && $command->status === 'working') {
            $command->update(['status' => 'qa']);
        }

        $room = in_array($task->task_type, ['planning', 'coordination', 'requirements', 'code_review'], true) ? 'meeting' : 'work';
        $this->agent($task->agent->slug, ['room' => $room, 'status' => $room === 'meeting' ? 'meeting' : 'working', 'task' => $task->title, 'task_type' => $task->task_type], $source);
        Feed::log($task->agent->slug, "mulai: {$task->title}", ['source' => $source, 'command_id' => $command->id, 'task_id' => $task->id]);

        return $task->refresh();
    }

    public function log(Task $task, string $kind, string $message, string $source = 'cli'): TaskLog
    {
        $kind = array_key_exists($kind, Hq::LOG) ? $kind : 'info';
        $log = TaskLog::create(['task_id' => $task->id, 'kind' => $kind, 'message' => Str::limit($message, 2000, '…')]);

        if (in_array($kind, ['write', 'fail'], true)) {
            $verb = $kind === 'write' ? 'menulis' : 'tes gagal:';
            Feed::log($task->agent->slug, "{$verb} ".Str::limit($message, 120, '…'), ['source' => $source, 'command_id' => $task->command_id, 'task_id' => $task->id]);
        }

        return $log;
    }

    /** $data: status (done|failed), summary, result_url, files, tests, tokens_in, tokens_out */
    public function finishTask(Task $task, array $data, string $source = 'api'): Task
    {
        $status = ($data['status'] ?? 'done') === 'failed' ? 'failed' : 'done';
        $in = (int) ($data['tokens_in'] ?? 0);
        $out = (int) ($data['tokens_out'] ?? 0);

        return DB::transaction(function () use ($task, $data, $status, $in, $out, $source) {
            $task->update([
                'status' => $status,
                'finished_at' => now(),
                'summary' => $data['summary'] ?? $task->summary,
                'result_url' => $data['result_url'] ?? $task->result_url,
                'files' => $data['files'] ?? $task->files,
                'tests' => $data['tests'] ?? $task->tests,
                'tokens_in' => $task->tokens_in + $in,
                'tokens_out' => $task->tokens_out + $out,
            ]);
            if ($in || $out) {
                TokenUsage::create(['agent_id' => $task->agent_id, 'task_id' => $task->id, 'tokens_in' => $in, 'tokens_out' => $out]);
            }

            $agent = $task->agent;
            $command = $task->command;

            if ($status === 'failed') {
                Feed::log($agent->slug, "gagal: {$task->title}", ['source' => $source, 'command_id' => $command->id, 'task_id' => $task->id]);
                $this->agent($agent->slug, ['status' => 'idle', 'task' => "Error: {$task->title}"], $source);
                $this->telegram->notify('fail', "❌ <b>{$agent->name}</b> gagal: ".e($task->title)."\nPerintah #{$command->id}: ".e($command->title)
                    ."\nBuka HQ untuk Ulangi atau Hentikan.");

                return $task->refresh();
            }

            Feed::log($agent->slug, "selesai: {$task->title}", ['source' => $source, 'command_id' => $command->id, 'task_id' => $task->id]);

            // Tes Natt gagal → tugas perbaikan untuk developer terakhir + tes ulang (maks. 2 putaran).
            $failed = (int) ($data['tests']['failed'] ?? 0);
            if (in_array($task->task_type, Hq::QA_TYPES, true) && $failed > 0) {
                $this->queueFixRound($task, $failed, $data['tests']['failures'] ?? [], $source);
            }
            // Selesai satu tugas → istirahat sejenak di pantry/lounge (terlihat di kantor 3D).
            $this->agent($agent->slug, ['room' => $task->id % 2 ? 'pantry' : 'lounge', 'task' => null], $source);

            if (! $command->tasks()->where('status', '!=', 'done')->exists()) {
                $this->completeCommand($command, $source);
            }

            return $task->refresh();
        });
    }

    public function quotaWait(Task $task, ?Carbon $resumeAt, string $source = 'api'): Task
    {
        $task->update(['status' => 'quota_wait', 'resume_at' => $resumeAt]);
        $at = $resumeAt ? $resumeAt->timezone(config('office.timezone'))->format('H:i') : 'reset kuota';
        TaskLog::create(['task_id' => $task->id, 'kind' => 'info', 'message' => "Dijeda — kuota Claude Pro habis. Lanjut otomatis ±{$at} WIB"]);

        Feed::log($task->agent->slug, "dijeda — menunggu kuota (lanjut ±{$at})", ['source' => $source, 'command_id' => $task->command_id, 'task_id' => $task->id]);
        $this->agent($task->agent->slug, ['room' => 'lounge', 'status' => 'quota', 'task' => "Menunggu kuota — lanjut ±{$at}"], $source);
        $this->telegram->notify('quota', "⏸ <b>{$task->agent->name}</b> dijeda: kuota Claude Pro habis.\nTugas: ".e($task->title)."\nLanjut otomatis ±{$at} WIB.");

        return $task->refresh();
    }

    private function completeCommand(Command $command, string $source): void
    {
        $command->update(['status' => 'done', 'finished_at' => now()]);
        $tasks = $command->tasks()->with('agent')->get();
        $tokens = $tasks->sum(fn ($t) => $t->tokensTotal());
        $tests = $tasks->pluck('tests')->filter();
        $passed = $tests->sum(fn ($t) => (int) ($t['passed'] ?? 0));
        $failed = $tests->sum(fn ($t) => (int) ($t['failed'] ?? 0));
        $duration = $command->approved_at ? $command->approved_at->diffForHumans(now(), true) : '—';
        $agents = $tasks->pluck('agent.name')->unique()->join(', ', ' dan ');

        $body = collect($tasks)->map(fn ($t) => "• {$t->agent->name}: {$t->title}".($t->summary ? " — {$t->summary}" : ''))->join("\n");
        Report::create([
            'type' => 'project',
            'date' => now(config('office.timezone'))->toDateString(),
            'command_id' => $command->id,
            'title' => $command->title,
            'body' => "Dikerjakan oleh {$agents}.\n{$body}",
            'stats' => [
                'tasks' => $tasks->count(), 'duration' => $duration, 'tests' => $passed + $failed ? "{$passed}/".($passed + $failed) : '—',
                'agents' => $tasks->pluck('agent_id')->unique()->count(), 'tokens' => $tokens,
            ],
        ]);

        Feed::log('peter', "melaporkan “{$command->title}” selesai", ['source' => $source, 'command_id' => $command->id]);
        $this->agent('peter', ['room' => 'work', 'status' => 'idle', 'task' => null], $source);
        $preview = $command->preview_url ?: $tasks->pluck('result_url')->filter()->last();
        $this->telegram->notify('done', "✅ Selesai #{$command->id}: <b>".e($command->title)."</b>\n{$tasks->count()} tugas · {$duration} · ".Hq::tokens($tokens).' token'
            .($preview ? "\nPreview: ".e($preview) : '')
            .($command->repo_url ? "\nKode: ".e($command->repo_url) : ''));
    }

    /** Perintah lama (sebelum Fase 2) belum punya slug → buat agar folder & link preview benar. */
    private function ensureSlug(Command $command): void
    {
        if (! $command->slug) {
            $slug = Str::slug(Str::limit($command->title, 40, ''));
            $command->update(['slug' => $command->id.'-'.($slug !== '' ? $slug : 'proyek')]);
        }
    }

    private function queueFixRound(Task $qa, int $failed, array $failures, string $source): void
    {
        $command = $qa->command;
        $list = collect($failures)->take(15)->map(fn ($f) => "- {$f}")->join("\n");
        if ($command->fix_rounds >= 2) {
            Feed::log('natt', "masih ada {$failed} tes gagal setelah 2 putaran perbaikan — perlu keputusan Rome", ['source' => $source, 'command_id' => $command->id, 'task_id' => $qa->id]);
            $this->telegram->notify('fail', "⚠️ #{$command->id} ".e($command->title).": masih {$failed} tes gagal setelah 2 putaran perbaikan.\nCek HQ untuk Ulangi atau terima apa adanya.");

            return;
        }

        $dev = $command->tasks()->with('agent')->where('position', '<', $qa->position)
            ->whereNotIn('task_type', Hq::QA_TYPES)->whereHas('agent', fn ($q) => $q->whereNotIn('slug', ['peter', 'natt']))
            ->reorder()->orderByDesc('position')->first();
        if (! $dev) {
            return;
        }

        $pos = (int) $command->tasks()->max('position');
        $command->tasks()->create([
            'plan_id' => $qa->plan_id, 'agent_id' => $dev->agent_id, 'position' => $pos + 1, 'status' => 'queued',
            'title' => "Perbaiki {$failed} tes gagal", 'task_type' => $dev->task_type,
            'brief' => "Natt menemukan {$failed} tes gagal. Perbaiki penyebabnya tanpa merusak fitur lain:\n{$list}",
        ]);
        $command->tasks()->create([
            'plan_id' => $qa->plan_id, 'agent_id' => $qa->agent_id, 'position' => $pos + 2, 'status' => 'queued',
            'title' => 'Tes ulang setelah perbaikan', 'task_type' => $qa->task_type,
            'brief' => "Ulangi semua tes, pastikan yang sebelumnya gagal sudah lulus:\n{$list}",
        ]);
        $command->update(['fix_rounds' => $command->fix_rounds + 1, 'status' => 'working']);
        Feed::log('natt', "mengembalikan {$failed} tes gagal ke {$dev->agent->name} (putaran {$command->fix_rounds})", ['source' => $source, 'command_id' => $command->id, 'task_id' => $qa->id]);
    }

    private function agent(string $slug, array $data, string $source): void
    {
        $agent = Agent::where('slug', $slug)->first();
        if ($agent) {
            $this->move->handle($agent, $data, in_array($source, ['web', 'api', 'cli', 'telegram'], true) ? $source : 'web');
        }
    }
}
