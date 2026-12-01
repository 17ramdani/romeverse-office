@php($b = $task->badge())
<div class="info">
    @include('hq.partials.badge', ['b' => $b, 'live' => $task->status === 'running'])
    <span>{{ $task->durationLabel() }}</span>
    @if ($task->tokensTotal())<span class="mono">{{ \App\Support\Hq::tokens($task->tokensTotal()) }} token (in {{ \App\Support\Hq::tokens((int) $task->tokens_in) }} · out {{ \App\Support\Hq::tokens((int) $task->tokens_out) }})</span>@endif
    @if ($task->attempts > 1)<span>percobaan {{ $task->attempts }}</span>@endif
</div>
