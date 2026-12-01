<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Command;
use App\Models\Report;
use App\Models\Task;
use App\Services\CommandFlow;
use App\Services\Quota;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * API untuk "runner" agent (Fase 2: Claude Code di VPS).
 * Semua endpoint butuh Bearer token (OFFICE_API_TOKEN atau token dari HQ → Pengaturan).
 *
 *   GET  /api/hq/commands/drafts         perintah yang menunggu rencana Peter
 *   POST /api/hq/commands/{id}/plan      Peter mengirim rencana
 *   GET  /api/hq/queue/next              tugas berikutnya (satu per satu)
 *   POST /api/hq/tasks/{id}/start|log|finish|quota-wait
 *   POST /api/hq/quota                   laporan sisa kuota Claude Pro
 *   POST /api/hq/reports                 laporan harian / proyek dari Peter
 */
class RunnerController extends Controller
{
    public function __construct(private CommandFlow $flow) {}

    public function drafts(): JsonResponse
    {
        $rows = Command::with('plans')->where('status', 'draft')->oldest()->get()->map(fn (Command $c) => [
            'id' => $c->id, 'title' => $c->title, 'body' => $c->body, 'feedback' => $c->feedback,
            'previous_plan' => $c->plans->first()?->only(['summary', 'features', 'steps', 'feedback']),
        ]);

        return response()->json(['commands' => $rows]);
    }

    public function plan(Request $request, Command $command): JsonResponse
    {
        $data = $request->validate([
            'summary' => ['required', 'string', 'max:4000'],
            'features' => ['nullable', 'array'], 'features.*' => ['string', 'max:300'],
            'estimate' => ['nullable', 'string', 'max:80'],
            'estimate_tokens' => ['nullable', 'integer', 'min:0'],
            'steps' => ['required', 'array', 'min:1', 'max:20'],
            'steps.*.agent' => ['required', 'string'],
            'steps.*.task_type' => ['required', 'string'],
            'steps.*.title' => ['required', 'string', 'max:200'],
            'steps.*.estimate_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
        ]);

        $command = $this->flow->storePlan($command, $data, 'api');

        return response()->json(['command' => $command->only(['id', 'title', 'status'])], 201);
    }

    public function next(): JsonResponse
    {
        $task = $this->flow->nextTask();
        if (! $task) {
            return response()->json(['task' => null]);
        }

        return response()->json(['task' => [
            'id' => $task->id, 'title' => $task->title, 'task_type' => $task->task_type, 'status' => $task->status,
            'agent' => $task->agent->slug, 'estimate_minutes' => $task->estimate_minutes, 'attempts' => $task->attempts,
            'command' => ['id' => $task->command->id, 'title' => $task->command->title, 'body' => $task->command->body],
        ]]);
    }

    public function start(Task $task): JsonResponse
    {
        abort_unless(in_array($task->status, ['queued', 'quota_wait'], true), 409, 'Tugas tidak dalam antrean.');

        return response()->json(['task' => $this->flow->startTask($task, 'api')->only(['id', 'status', 'attempts'])]);
    }

    public function log(Request $request, Task $task): JsonResponse
    {
        $data = $request->validate(['kind' => ['required', 'string', 'max:16'], 'message' => ['required', 'string', 'max:4000']]);
        $log = $this->flow->log($task, $data['kind'], $data['message'], 'cli');

        return response()->json(['id' => $log->id], 201);
    }

    public function finish(Request $request, Task $task): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:done,failed'],
            'summary' => ['nullable', 'string', 'max:4000'],
            'result_url' => ['nullable', 'url', 'max:500'],
            'files' => ['nullable', 'array', 'max:200'],
            'files.*.path' => ['required_with:files', 'string', 'max:300'],
            'files.*.add' => ['nullable', 'integer'], 'files.*.del' => ['nullable', 'integer'],
            'tests' => ['nullable', 'array'],
            'tests.passed' => ['nullable', 'integer'], 'tests.failed' => ['nullable', 'integer'],
            'tests.failures' => ['nullable', 'array'], 'tests.failures.*' => ['string', 'max:300'],
            'tokens_in' => ['nullable', 'integer', 'min:0'], 'tokens_out' => ['nullable', 'integer', 'min:0'],
        ]);

        return response()->json(['task' => $this->flow->finishTask($task, $data, 'api')->only(['id', 'status'])]);
    }

    public function quotaWait(Request $request, Task $task): JsonResponse
    {
        $data = $request->validate(['resume_at' => ['nullable', 'date']]);
        $at = isset($data['resume_at']) ? Carbon::parse($data['resume_at']) : null;

        return response()->json(['task' => $this->flow->quotaWait($task, $at, 'api')->only(['id', 'status', 'resume_at'])]);
    }

    public function quota(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_pct' => ['nullable', 'integer', 'min:0', 'max:100'],
            'session_reset_at' => ['nullable', 'date'],
            'weekly_pct' => ['nullable', 'integer', 'min:0', 'max:100'],
            'weekly_reset_at' => ['nullable', 'date'],
        ]);

        return response()->json(['quota' => Quota::update($data)]);
    }

    public function report(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:daily,project'],
            'date' => ['nullable', 'date'],
            'command_id' => ['nullable', 'exists:commands,id'],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:8000'],
            'stats' => ['nullable', 'array'],
        ]);
        $data['date'] ??= now(config('office.timezone'))->toDateString();

        return response()->json(['report' => Report::create($data)->only(['id', 'type', 'date'])], 201);
    }
}
