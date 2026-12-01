@foreach ($agents as $a)
    <a class="agent-card" href="{{ $a['task_id'] ? route('hq.tasks.show', $a['task_id']) : route('hq.agents', $a['slug']) }}">
        <span class="stripe" style="background: {{ $a['color'] }}"></span>
        <span class="who">
            @include('hq.partials.avatar', ['slug' => $a['slug'], 'size' => 44])
            <span style="min-width: 0"><span class="name">{{ $a['name'] }}</span><span class="role">{{ $a['role'] }}</span></span>
        </span>
        <span>@include('hq.partials.badge', ['b' => $a['badge'], 'live' => in_array($a['badge']['label'], ['Bekerja', 'Meeting'])])</span>
        <span class="task">{{ \Illuminate\Support\Str::limit($a['task'], 90) }}</span>
        <span class="bar"><span style="width: {{ $a['pct'] }}%; background: {{ $a['bar'] }}"></span></span>
        <span class="meta"><span>{{ $a['room'] }}</span><span>{{ $a['last'] }}</span></span>
        <span class="meta tok"><span>Token hari ini</span><b>{{ $a['tokens'] }}</b></span>
    </a>
@endforeach
