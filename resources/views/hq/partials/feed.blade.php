<ul class="feed">
    @forelse ($feed as $f)
        @php($p = \App\Services\HqData::person($f->actor))
        <li>
            <span class="dot-avatar" style="background: {{ $p['color'] }}; color: {{ $p['ink'] }}">{{ $p['initial'] }}</span>
            <span style="min-width: 0">
                <b>{{ $p['name'] }}</b> {{ $f->message }}
                <span class="meta">{{ $f->room ?? '—' }} · <span class="chip-src">{{ $f->source ?? 'web' }}</span>
                    @if ($f->task_id) · <a href="{{ route('hq.tasks.show', $f->task_id) }}">tugas #{{ $f->task_id }}</a>@endif
                </span>
            </span>
            <span class="time">{{ \App\Support\Hq::ago($f->created_at) }}</span>
        </li>
    @empty
        <li><span></span><span class="muted">Belum ada aktivitas. Kirim perintah pertama ke Peter.</span><span></span></li>
    @endforelse
</ul>
