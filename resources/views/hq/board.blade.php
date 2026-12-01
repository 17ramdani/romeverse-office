@extends('hq.layout', ['active' => 'papan', 'title' => 'Papan tugas'])

@section('content')
    <div class="page-head">
        <div>
            <h1 class="title">Papan tugas</h1>
            <p class="sub">{{ $active }} tugas aktif · dikerjakan berurutan, satu per satu</p>
        </div>
        <div class="seg" role="group" aria-label="Kelompokkan">
            <a href="{{ route('hq.board') }}" @if ($by === 'status') aria-current="true" @endif>Per status</a>
            <a href="{{ route('hq.board', ['per' => 'agent']) }}" @if ($by === 'agent') aria-current="true" @endif>Per agent</a>
        </div>
    </div>

    <div class="board-scroll" data-autorefresh="8">
        <div class="board">
            @foreach ($cols as $col)
                <section class="board-col" aria-label="{{ $col['label'] }}">
                    <div class="head">
                        <span><span class="dot" style="background: {{ $col['color'] }}; border-radius: {{ $col['round'] }}"></span>{{ $col['label'] }}</span>
                        <span class="muted mono" style="font-size: 12px">{{ $col['tasks']->count() }}</span>
                    </div>
                    @forelse ($col['tasks'] as $t)
                        <a class="task-card" href="{{ route('hq.tasks.show', $t) }}">
                            <span class="row-between">
                                <span style="display: inline-flex; align-items: center; gap: 8px; font-size: 13px">@include('hq.partials.person', ['slug' => $t->agent->slug]){{ $t->agent->name }}</span>
                                @if ($by === 'agent' || in_array($t->status, ['failed', 'stopped']))@include('hq.partials.badge', ['b' => $t->badge()])@endif
                            </span>
                            <span class="t">{{ $t->title }}</span>
                            <span class="muted" style="font-size: 12px">{{ $t->command->title }}</span>
                            @if (in_array($t->status, ['running', 'qa']))<span class="bar"><span style="width: {{ $t->progressPct() }}%"></span></span>@endif
                            <span class="meta"><span>{{ $t->typeLabel() }}</span><span>{{ $t->durationLabel() }}</span></span>
                        </a>
                    @empty
                        <p class="muted" style="margin: 0; padding: 8px 4px; font-size: 13px">Kosong</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    </div>
@endsection
