<?php

namespace App\Http\Controllers\Hq;

use App\Http\Controllers\Controller;
use App\Models\Command;
use App\Services\CommandFlow;
use App\Services\Quota;
use App\Support\Hq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommandController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('tahap', 'all');
        $all = Command::with(['plan', 'tasks'])->latest()->get();
        $rows = $filter === 'all' ? $all : $all->where('status', $filter);

        $tabs = collect(['all' => ['Semua', '#c79a6a']] + Hq::COMMAND)->map(fn ($m, $key) => [
            'key' => $key, 'label' => $m[0], 'dot' => $m[1], 'on' => $filter === $key,
            'n' => $key === 'all' ? $all->count() : $all->where('status', $key)->count(),
        ]);

        return view('hq.commands.index', ['rows' => $rows, 'tabs' => $tabs, 'filter' => $filter]);
    }

    public function store(Request $request, CommandFlow $flow): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'min:3', 'max:5000']]);
        $command = $flow->create($data['body'], 'web');

        return redirect()->route('hq.dashboard')->with('flash', "Perintah #{$command->id} terkirim — Peter menyusun rencana.");
    }

    public function show(Command $command): View
    {
        $command->load(['plan', 'plans', 'tasks.agent']);

        return view('hq.commands.show', ['command' => $command, 'plan' => $command->plan, 'quota' => Quota::get()]);
    }

    public function approve(Command $command, CommandFlow $flow): RedirectResponse
    {
        $flow->approve($command, 'web');

        return redirect()->route('hq.commands.show', $command)->with('decision', 'ok');
    }

    public function revise(Request $request, Command $command, CommandFlow $flow): RedirectResponse
    {
        $data = $request->validate(['feedback' => ['required', 'string', 'min:3', 'max:2000']]);
        $flow->requestChanges($command, $data['feedback'], 'web');

        return redirect()->route('hq.commands.show', $command)->with('decision', 'sent');
    }

    public function reject(Request $request, Command $command, CommandFlow $flow): RedirectResponse
    {
        $flow->reject($command, $request->input('reason'), 'web');

        return redirect()->route('hq.commands.show', $command)->with('decision', 'no');
    }
}
