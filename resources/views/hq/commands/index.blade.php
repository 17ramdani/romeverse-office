@extends('hq.layout', ['active' => 'perintah', 'title' => 'Perintah'])

@section('content')
    <div class="page-head">
        <div>
            <h1 class="title">Perintah</h1>
            <p class="sub">Semua perintah yang kamu kirim ke tim, dari rencana sampai selesai.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('hq.dashboard') }}#cmd-body">+ Perintah baru</a>
    </div>

    <nav class="tabs" aria-label="Filter tahap">
        @foreach ($tabs as $t)
            <a class="tab" href="{{ route('hq.commands', $t['key'] === 'all' ? [] : ['tahap' => $t['key']]) }}" @if ($t['on']) aria-current="true" @endif>
                <span class="dot" style="background: {{ $t['dot'] }}"></span>{{ $t['label'] }} <span class="muted">{{ $t['n'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="table-wrap">
        @if ($rows->isEmpty())
            <p class="empty">Belum ada perintah di tahap ini.</p>
        @else
            <table class="t">
                <thead><tr><th>Perintah</th><th>Tahap</th><th>Tim</th><th>Progres</th><th>Dikirim</th></tr></thead>
                <tbody>
                @foreach ($rows as $c)
                    @php($pr = $c->progress())
                    <tr>
                        <td>
                            <a class="title-link" href="{{ route('hq.commands.show', $c) }}">{{ $c->title }}</a>
                            <div class="muted" style="font-size: 13px">#{{ $c->id }} · {{ $c->note() }}</div>
                        </td>
                        <td>@include('hq.partials.badge', ['b' => $c->badge()])</td>
                        <td><span class="team">@foreach ($c->team() as $slug)@include('hq.partials.person', ['slug' => $slug])@endforeach</span></td>
                        <td style="min-width: 140px">
                            <span class="muted mono" style="font-size: 12px">{{ $pr['label'] }}</span>
                            @if ($pr['total'])<span class="bar" style="margin-top: 6px"><span style="width: {{ $pr['pct'] }}%"></span></span>@endif
                        </td>
                        <td class="muted" style="white-space: nowrap">{{ \App\Support\Hq::when($c->created_at) }} <span class="chip-src">{{ $c->source }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
