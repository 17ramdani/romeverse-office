@extends('hq.layout', ['active' => 'papan', 'title' => $task->title])

@section('content')
    @php($a = $task->agent)
    <div class="crumbs"><a href="{{ route('hq.board') }}">Papan tugas</a> / <a href="{{ route('hq.commands.show', $task->command) }}">{{ $task->command->title }}</a> / Tugas {{ $task->position }}</div>

    <section class="task-head">
        <div style="display: flex; gap: 14px; min-width: 0">
            @include('hq.partials.avatar', ['slug' => $a->slug, 'size' => 52])
            <div style="min-width: 0">
                <h1 class="title">{{ $task->title }}</h1>
                <div class="muted" style="font-size: 14px">{{ $a->name }} · {{ $task->typeLabel() }} · {{ $a->room?->name }}</div>
                <div data-task-head>@include('hq.partials.task-status')</div>
            </div>
        </div>
        <div class="chips">
            @if ($task->isActive())
                <form method="post" action="{{ route('hq.tasks.stop', $task) }}" onsubmit="return confirm('Hentikan tugas ini dan semua tugas berikutnya di perintah ini?')">@csrf<button class="btn btn-danger" type="submit">Hentikan</button></form>
            @endif
            @if (in_array($task->status, ['failed', 'stopped', 'done']))
                <form method="post" action="{{ route('hq.tasks.retry', $task) }}">@csrf<button class="btn" type="submit">Ulangi</button></form>
            @endif
            @if ($task->result_url)<a class="btn btn-primary" href="{{ $task->result_url }}" target="_blank" rel="noopener">Buka preview ↗</a>@endif
        </div>
    </section>

    <div class="cols">
        <div class="col-main">
            @if ($task->brief)
                <section class="card stack"><span class="eyebrow">Instruksi dari Peter</span><p style="margin: 0; white-space: pre-line">{{ $task->brief }}</p></section>
            @endif
            <section class="card stack">
                <div class="row-between"><h2 class="h2">Log proses</h2><span class="muted" style="font-size: 12px" data-log-state>{{ $task->isActive() ? 'auto-scroll aktif' : 'selesai' }}</span></div>
                <div class="log" data-task-log="{{ route('hq.tasks.live', $task) }}" data-running="{{ $task->isActive() ? 1 : 0 }}">@include('hq.partials.task-log')</div>
            </section>
            @if ($task->summary)
                <section class="card stack"><span class="eyebrow">Ringkasan hasil</span><p style="margin: 0; white-space: pre-line">{{ $task->summary }}</p></section>
            @endif
        </div>

        <div class="col-side">
            <section class="card files">
                <h2 class="h2" style="margin-bottom: 8px">File yang diubah</h2>
                @forelse ($task->files ?? [] as $f)
                    <div class="f"><span title="{{ $f['path'] }}">{{ $f['path'] }}</span><span><span style="color: var(--success)">+{{ $f['add'] ?? 0 }}</span> <span style="color: var(--error)">−{{ $f['del'] ?? 0 }}</span></span></div>
                @empty
                    <p class="muted" style="margin: 0; font-size: 13px">Belum ada file.</p>
                @endforelse
            </section>

            <section class="card stack">
                <h2 class="h2">Hasil tes Natt</h2>
                @if ($qa && $qa->tests)
                    @php($tt = $qa->tests)
                    <div class="test-nums">
                        <div><div class="big" style="color: var(--success)">{{ $tt['passed'] ?? 0 }}</div><span class="muted" style="font-size: 12px">lulus</span></div>
                        <div><div class="big" style="color: {{ ($tt['failed'] ?? 0) ? 'var(--error)' : 'var(--muted)' }}">{{ $tt['failed'] ?? 0 }}</div><span class="muted" style="font-size: 12px">gagal</span></div>
                    </div>
                    @if (! empty($tt['failures']))
                        <div class="fails">@foreach ($tt['failures'] as $f)✗ {{ $f }}<br>@endforeach</div>
                    @endif
                    @if ($qa->id !== $task->id)<a href="{{ route('hq.tasks.show', $qa) }}" style="font-size: 13px">Lihat tugas QA →</a>@endif
                @else
                    <p class="muted" style="margin: 0; font-size: 13px">Belum ada hasil tes untuk perintah ini.</p>
                @endif
            </section>
        </div>
    </div>
@endsection
