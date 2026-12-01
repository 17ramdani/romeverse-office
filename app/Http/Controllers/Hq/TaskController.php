<?php

namespace App\Http\Controllers\Hq;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Services\CommandFlow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function show(Task $task): View
    {
        $task->load(['agent.room', 'command', 'logs']);
        $qa = $task->command->tasks()->with('agent')->whereNotNull('tests')->where('id', '!=', $task->id)->latest('finished_at')->first();

        return view('hq.tasks.show', ['task' => $task, 'qa' => $task->tests ? $task : $qa]);
    }

    public function live(Task $task): JsonResponse
    {
        $task->load(['agent.room', 'command', 'logs']);

        return response()->json([
            'log' => view('hq.partials.task-log', ['task' => $task])->render(),
            'head' => view('hq.partials.task-status', ['task' => $task])->render(),
            'running' => $task->isActive(),
        ]);
    }

    public function stop(Task $task, CommandFlow $flow): RedirectResponse
    {
        $flow->stopTask($task, 'web');

        return back()->with('flash', 'Tugas dihentikan.');
    }

    public function retry(Task $task, CommandFlow $flow): RedirectResponse
    {
        $flow->retryTask($task, 'web');

        return back()->with('flash', 'Tugas diantrekan ulang.');
    }
}
