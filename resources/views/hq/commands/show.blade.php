@extends('hq.layout', ['active' => 'perintah', 'title' => $command->title])

@section('content')
    @php
        $decision = session('decision');
        $steps = $plan?->steps ?? [];
        $types = config('jobdesk.task_types');
        $q = $quota;
        $sessionLeft = $q['session_pct'] ?? null;
    @endphp
    <div class="crumbs"><a href="{{ route('hq.commands') }}">Perintah</a> / #{{ $command->id }}</div>
    <div class="page-head">
        <div style="min-width: 0">
            <h1 class="title">{{ $command->title }}</h1>
            <p class="sub">Dikirim {{ \App\Support\Hq::when($command->created_at) }} lewat <span class="chip-src">{{ $command->source }}</span> · {{ $command->note() }}
                @if ($command->project_type) · {{ \App\Models\Command::PROJECT_TYPES[$command->project_type] ?? $command->project_type }}@endif</p>
        </div>
        <div class="chips" style="align-items: center">
            @if ($command->repo_url)
                <a class="btn btn-s" href="{{ $command->repo_url }}" target="_blank" rel="noopener">Kode di GitHub ↗</a>
            @endif
            @if ($command->preview_url && in_array($command->status, ['working', 'qa', 'done']))
                <a class="btn btn-s {{ $command->status === 'done' ? 'btn-primary' : '' }}" href="{{ $command->preview_url }}" target="_blank" rel="noopener">Buka preview ↗</a>
            @endif
            @include('hq.partials.badge', ['b' => $command->badge()])
        </div>
    </div>

    <div class="cols">
        <div class="col-main">
            <section class="card stack">
                <span class="eyebrow">Perintahmu</span>
                <p style="margin: 0; white-space: pre-line">{{ $command->body }}</p>
                @if ($command->feedback)
                    <p class="muted" style="margin: 0; font-size: 13px">Catatan terakhir untuk Peter: “{{ $command->feedback }}”</p>
                @endif
            </section>

            @if (! $plan)
                <section class="card stack">
                    <h2 class="h2">Peter sedang menyusun rencana…</h2>
                    <p class="muted" style="margin: 0">Rencana akan muncul di sini dan dikirim ke Telegram. Untuk uji coba sebelum runner aktif: <code class="mono">php artisan hq:plan {{ $command->id }} --demo</code></p>
                </section>
            @else
                <section class="card stack">
                    <div class="row-between"><span class="eyebrow">Rencana Peter</span>@include('hq.partials.badge', ['b' => \App\Support\Hq::badge(\App\Support\Hq::COMMAND, $plan->status === 'pending' ? 'waiting' : ($plan->status === 'approved' ? 'working' : ($plan->status === 'rejected' ? 'rejected' : 'draft')))])</div>
                    <p style="margin: 0">{{ $plan->summary }}</p>
                    @if ($plan->features)
                        <div><h2 class="h2" style="font-size: 15px; margin-bottom: 8px">Fitur</h2><ul class="features">@foreach ($plan->features as $f)<li>{{ $f }}</li>@endforeach</ul></div>
                    @endif
                </section>

                <section class="card steps">
                    <div class="row-between" style="margin-bottom: 4px"><h2 class="h2">Langkah kerja</h2><span class="muted" style="font-size: 13px">{{ count($steps) }} tugas · berurutan</span></div>
                    @foreach ($steps as $i => $s)
                        @php($p = \App\Services\HqData::person($s['agent']))
                        @php($t = $command->tasks->firstWhere('position', $i + 1))
                        <div class="step">
                            <span class="muted mono">{{ $i + 1 }}</span>
                            @include('hq.partials.person', ['slug' => $s['agent']])
                            <span style="min-width: 0">
                                @if ($t)<a class="t" href="{{ route('hq.tasks.show', $t) }}" style="color: var(--text); text-decoration: none">{{ $s['title'] }}</a>@else<span class="t">{{ $s['title'] }}</span>@endif
                                <span class="muted" style="font-size: 13px">{{ $p['name'] }} · {{ $types[$s['task_type']] ?? $s['task_type'] }}</span>
                                @if (! empty($s['detail']))<span style="display: block; font-size: 13px; margin-top: 4px">{{ \Illuminate\Support\Str::limit($s['detail'], 220) }}</span>@endif
                            </span>
                            <span style="text-align: right">
                                @if ($t)@include('hq.partials.badge', ['b' => $t->badge()])@else<span class="muted mono" style="font-size: 12px">{{ ! empty($s['estimate_minutes']) ? '±'.$s['estimate_minutes'].' mnt' : '' }}</span>@endif
                            </span>
                        </div>
                    @endforeach
                    @foreach ($command->tasks->where('position', '>', count($steps)) as $t)
                        <div class="step">
                            <span class="muted mono">{{ $t->position }}</span>
                            @include('hq.partials.person', ['slug' => $t->agent->slug])
                            <span style="min-width: 0">
                                <a class="t" href="{{ route('hq.tasks.show', $t) }}" style="color: var(--text); text-decoration: none">{{ $t->title }}</a>
                                <span class="muted" style="font-size: 13px">{{ $t->agent->name }} · putaran perbaikan</span>
                            </span>
                            <span style="text-align: right">@include('hq.partials.badge', ['b' => $t->badge()])</span>
                        </div>
                    @endforeach
                </section>
            @endif
        </div>

        <div class="col-side">
            @if ($plan)
                <section class="card stack {{ $sessionLeft !== null && $sessionLeft < 30 ? 'warn' : '' }}">
                    <span class="eyebrow">Perkiraan kuota</span>
                    <div class="big">{{ $plan->estimate ?? '—' }}</div>
                    <span class="muted" style="font-size: 13px">{{ count($steps) }} tugas{{ $plan->estimate_tokens ? ' · ±'.\App\Support\Hq::tokens($plan->estimate_tokens).' token' : '' }}</span>
                    @if ($sessionLeft !== null)
                        <p style="margin: 0; font-size: 13px">Sisa sesi sekarang {{ $sessionLeft }}%. Kalau kuota habis di tengah jalan, tugas masuk “Menunggu kuota” dan lanjut otomatis setelah reset{{ $q['session_reset_at'] ? ' '.$q['session_reset_at']->format('H:i') : '' }}.</p>
                    @endif
                </section>
            @endif

            @if ($decision)
                @php([$dt, $dx, $dl, $dh] = match ($decision) {
                    'ok' => ['Rencana disetujui', 'Tugas pertama masuk antrean. Kamu dapat notifikasi Telegram saat selesai.', 'Pantau di papan tugas →', route('hq.board')],
                    'no' => ['Rencana ditolak', 'Peter diberi tahu. Perintah ini tidak akan dikerjakan.', 'Kembali ke perintah →', route('hq.commands')],
                    default => ['Permintaan ubah terkirim', 'Peter menyusun ulang rencana. Kamu diberi tahu saat versi baru siap.', 'Kembali ke dashboard →', route('hq.dashboard')],
                })
                <section class="card stack" role="status">
                    <h2 class="h2">{{ $dt }}</h2>
                    <p class="muted" style="margin: 0">{{ $dx }}</p>
                    <a href="{{ $dh }}">{{ $dl }}</a>
                </section>
            @elseif ($command->status === 'waiting' && $plan)
                <section class="card decision" id="keputusan">
                    <span class="eyebrow">Keputusanmu</span>
                    <form method="post" action="{{ route('hq.commands.approve', $command) }}">@csrf<button class="btn btn-primary btn-block" type="submit">Setujui rencana</button></form>
                    <details>
                        <summary class="btn btn-block" style="list-style: none">Minta ubah</summary>
                        <form method="post" action="{{ route('hq.commands.revise', $command) }}" class="decision" style="margin-top: 10px">@csrf
                            <label class="field" for="feedback">Apa yang perlu Peter ubah?</label>
                            <textarea id="feedback" name="feedback" required minlength="3" maxlength="2000"></textarea>
                            <button class="btn btn-primary" type="submit">Kirim ke Peter</button>
                        </form>
                    </details>
                    <details id="tolak">
                        <summary class="btn btn-danger btn-block" style="list-style: none">Tolak</summary>
                        <form method="post" action="{{ route('hq.commands.reject', $command) }}" class="decision" style="margin-top: 10px">@csrf
                            <label class="field" for="reason">Alasan (opsional)</label>
                            <textarea id="reason" name="reason" maxlength="1000"></textarea>
                            <button class="btn btn-danger" type="submit">Tolak rencana</button>
                        </form>
                    </details>
                    <p class="muted" style="margin: 0; font-size: 13px">Bisa juga dari Telegram: <code class="mono">/setuju {{ $command->id }}</code></p>
                </section>
            @endif

            @if ($command->plans->count() > 1)
                <section class="card stack">
                    <span class="eyebrow">Riwayat rencana</span>
                    @foreach ($command->plans as $p)
                        <div class="row-between" style="font-size: 13px"><span>Versi {{ $command->plans->count() - $loop->index }} · {{ \App\Support\Hq::when($p->created_at) }}</span><span class="muted">{{ $p->status }}</span></div>
                        @if ($p->feedback)<span class="muted" style="font-size: 12px">“{{ $p->feedback }}”</span>@endif
                    @endforeach
                </section>
            @endif
        </div>
    </div>
@endsection
