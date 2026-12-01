@php($p = \App\Services\HqData::person($slug))
<span class="dot-avatar" style="background: {{ $p['color'] }}; color: {{ $p['ink'] }}" title="{{ $p['name'] }}">{{ $p['initial'] }}</span>
