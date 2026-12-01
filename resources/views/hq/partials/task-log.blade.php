@forelse ($task->logs as $l)
    @php([$k, $c] = $l->kindMeta())
    <div class="l"><span class="muted">{{ $l->created_at->timezone(config('office.timezone'))->format('H:i:s') }}</span><span style="color: {{ $c }}">{{ $k }}</span><span>{{ $l->message }}</span></div>
@empty
    <div class="muted">Belum ada log. Log muncul di sini saat agent mulai bekerja.</div>
@endforelse
