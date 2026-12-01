<section class="card stack">
    <div class="row-between"><h2 class="h2">Perintah aktif</h2><a href="{{ route('hq.commands') }}" style="font-size: 13px">Semua</a></div>
    @forelse ($commands as $c)
        @php($pr = $c->progress())
        <a class="mini-cmd" href="{{ route('hq.commands.show', $c) }}">
            <b style="font-size: 14px">{{ $c->title }}</b>
            <span class="row-between">@include('hq.partials.badge', ['b' => $c->badge()])<span class="muted mono" style="font-size: 12px">{{ $pr['label'] }}</span></span>
            @if ($pr['total'])<span class="bar"><span style="width: {{ $pr['pct'] }}%"></span></span>@endif
        </a>
    @empty
        <p class="muted" style="margin: 0; font-size: 13px">Tidak ada perintah aktif.</p>
    @endforelse
</section>
