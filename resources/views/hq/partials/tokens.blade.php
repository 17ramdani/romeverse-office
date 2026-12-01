<section class="card stack">
    <div class="row-between"><h2 class="h2">Token terpakai</h2><span class="muted" style="font-size: 12px">Hari ini</span></div>
    <div>
        <div class="huge">{{ \App\Support\Hq::tokens($tokenToday['in'] + $tokenToday['out']) }}</div>
        <span class="muted" style="font-size: 12px">input {{ \App\Support\Hq::tokens($tokenToday['in']) }} · output {{ \App\Support\Hq::tokens($tokenToday['out']) }} · minggu ini {{ \App\Support\Hq::tokens($tokenToday['week']) }}</span>
    </div>
    @foreach ($tokenRows as $t)
        <div class="tok-row"><span>{{ $t['name'] }}</span><span class="bar"><span style="width: {{ $t['pct'] }}%; background: {{ $t['color'] }}"></span></span><span class="v">{{ $t['v'] }}</span></div>
    @endforeach
</section>
