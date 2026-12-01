@if ($pending && $pending->plan)
    @php($plan = $pending->plan)
    <section class="card stack" style="border-color: var(--quota)" aria-labelledby="pending-title">
        <div class="row-between">
            <span class="eyebrow">Menunggu persetujuanmu</span>
            @include('hq.partials.badge', ['b' => \App\Support\Hq::badge(\App\Support\Hq::COMMAND, 'waiting')])
        </div>
        <div>
            <h2 class="h2" id="pending-title">{{ $pending->title }}</h2>
            <p class="sub">Peter: {{ \Illuminate\Support\Str::limit($plan->summary, 220) }}</p>
        </div>
        <ol class="plan-list">
            @foreach (array_slice($plan->steps ?? [], 0, 6) as $i => $s)
                @php($p = \App\Services\HqData::person($s['agent']))
                <li><span class="n">{{ $i + 1 }}</span>@include('hq.partials.person', ['slug' => $s['agent']])<span><b>{{ $p['name'] }}</b> · {{ $s['title'] }}</span></li>
            @endforeach
        </ol>
        <p class="muted" style="margin: 0; font-size: 13px">Perkiraan kuota: {{ $plan->estimate ?? '—' }} · {{ count($plan->steps ?? []) }} tugas</p>
        <div class="chips">
            <form method="post" action="{{ route('hq.commands.approve', $pending) }}">@csrf<button class="btn btn-primary" type="submit">Setujui</button></form>
            <a class="btn" href="{{ route('hq.commands.show', $pending) }}">Lihat &amp; ubah</a>
            <a class="btn btn-danger" href="{{ route('hq.commands.show', $pending) }}#tolak">Tolak</a>
        </div>
    </section>
@endif
