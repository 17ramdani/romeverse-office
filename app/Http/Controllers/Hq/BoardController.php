<?php

namespace App\Http\Controllers\Hq;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Task;
use App\Support\Hq;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BoardController extends Controller
{
    public function index(Request $request): View
    {
        $by = $request->query('per') === 'agent' ? 'agent' : 'status';
        // Tugas aktif + yang selesai/berhenti dalam 3 hari terakhir.
        $tasks = Task::with(['agent', 'command'])
            ->where(fn ($q) => $q->whereIn('status', ['queued', 'running', 'quota_wait', 'qa'])->orWhere('updated_at', '>=', now()->subDays(3)))
            ->orderBy('command_id')->orderBy('position')->get();

        if ($by === 'status') {
            $map = ['queued' => ['queued'], 'running' => ['running'], 'quota_wait' => ['quota_wait'], 'qa' => ['qa'], 'done' => ['done', 'failed', 'stopped']];
            $cols = collect($map)->map(function ($statuses, $key) use ($tasks) {
                $m = Hq::TASK[$key];

                return ['label' => $m[0], 'color' => $m[1], 'round' => '50%', 'tasks' => $tasks->whereIn('status', $statuses)->values()];
            })->values();
        } else {
            $cols = Agent::orderBy('id')->get()->map(fn (Agent $a) => [
                'label' => "{$a->name} · {$a->short_role}", 'color' => $a->color, 'round' => '999px',
                'tasks' => $tasks->where('agent_id', $a->id)->values(),
            ]);
        }

        $active = $tasks->whereIn('status', ['queued', 'running', 'quota_wait', 'qa'])->count();

        return view('hq.board', ['cols' => $cols, 'by' => $by, 'active' => $active, 'total' => $tasks->count()]);
    }
}
