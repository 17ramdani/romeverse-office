{{-- Avatar agent (dari desain Romeverse HQ). Pakai: @include('hq.partials.avatar', ['slug' => 'raul', 'size' => 48]) --}}
@php($uid = 'av'.\Illuminate\Support\Str::random(6))
<span class="avatar" style="width: {{ $size ?? 48 }}px; height: {{ $size ?? 48 }}px">
@if(($slug ?? '') === 'peter')
<svg viewBox="0 0 100 100" width="100%" height="100%" role="img" aria-label="Avatar Peter" style="display: block"><circle cx="50" cy="50" r="50" fill="#7b5bd6"/><g clip-path="url(#{{ $uid }})"><path d="M20 100 Q22 80 38 76 L62 76 Q78 80 80 100 Z" fill="#f3efe8"/><rect x="45" y="71" width="10" height="8" rx="3" fill="#00000000"/><path d="M44 76 L50 84 L56 76 Z" fill="#e6dfd4"/><path d="M48.5 78 L51.5 78 L52.5 92 L50 95 L47.5 92 Z" fill="#c79a6a"/><ellipse cx="28.5" cy="56" rx="4" ry="5" fill="#f2c9a0"/><ellipse cx="71.5" cy="56" rx="4" ry="5" fill="#f2c9a0"/>
<circle cx="50" cy="54" r="22" fill="#f2c9a0"/>
<ellipse cx="41.5" cy="57" rx="2.6" ry="3.2" fill="#2a1f1a"/><ellipse cx="58.5" cy="57" rx="2.6" ry="3.2" fill="#2a1f1a"/>
<circle cx="42.4" cy="55.8" r="0.9" fill="#ffffff"/><circle cx="59.4" cy="55.8" r="0.9" fill="#ffffff"/>
<ellipse cx="36" cy="64" rx="3.6" ry="2.2" fill="#f08a9a" opacity="0.55"/><ellipse cx="64" cy="64" rx="3.6" ry="2.2" fill="#f08a9a" opacity="0.55"/>
<path d="M45 65 Q50 70 55 65" fill="none" stroke="#7a3b2e" stroke-width="2" stroke-linecap="round"/><path d="M27 52 Q26 30 48 29 Q70 28 73 50 Q66 40 56 38 Q46 44 32 42 Q28 46 27 52 Z" fill="#4a3426"/><path d="M56 38 Q62 33 68 40" fill="none" stroke="#4a3426" stroke-width="3"/><circle cx="41.5" cy="57" r="6.5" fill="none" stroke="#2b2118" stroke-width="1.8"/><circle cx="58.5" cy="57" r="6.5" fill="none" stroke="#2b2118" stroke-width="1.8"/><path d="M48 57 L52 57" stroke="#2b2118" stroke-width="1.8"/></g><defs><clipPath id="{{ $uid }}"><circle cx="50" cy="50" r="50"/></clipPath></defs></svg>
@elseif(($slug ?? '') === 'raul')
<svg viewBox="0 0 100 100" width="100%" height="100%" role="img" aria-label="Avatar Raul" style="display: block"><circle cx="50" cy="50" r="50" fill="#3c6fd1"/><g clip-path="url(#{{ $uid }})"><path d="M20 100 Q22 80 38 76 L62 76 Q78 80 80 100 Z" fill="#24282d"/><rect x="45" y="71" width="10" height="8" rx="3" fill="#00000000"/><path d="M42 77 Q50 83 58 77" fill="none" stroke="#3c6fd1" stroke-width="2"/><ellipse cx="28.5" cy="56" rx="4" ry="5" fill="#e0ac7e"/><ellipse cx="71.5" cy="56" rx="4" ry="5" fill="#e0ac7e"/>
<circle cx="50" cy="54" r="22" fill="#e0ac7e"/>
<ellipse cx="41.5" cy="57" rx="2.6" ry="3.2" fill="#2a1f1a"/><ellipse cx="58.5" cy="57" rx="2.6" ry="3.2" fill="#2a1f1a"/>
<circle cx="42.4" cy="55.8" r="0.9" fill="#ffffff"/><circle cx="59.4" cy="55.8" r="0.9" fill="#ffffff"/>
<ellipse cx="36" cy="64" rx="3.6" ry="2.2" fill="#f08a9a" opacity="0.55"/><ellipse cx="64" cy="64" rx="3.6" ry="2.2" fill="#f08a9a" opacity="0.55"/>
<path d="M45 65 Q50 70 55 65" fill="none" stroke="#7a3b2e" stroke-width="2" stroke-linecap="round"/><path d="M27 50 L30 34 L36 40 L39 27 L45 36 L50 24 L55 35 L61 27 L64 39 L70 33 L73 50 Q68 40 50 40 Q32 40 27 50 Z" fill="#1d1d24"/><path d="M26 56 Q26 26 50 26 Q74 26 74 56" fill="none" stroke="#c79a6a" stroke-width="4"/><rect x="21" y="50" width="9" height="14" rx="4" fill="#c79a6a"/><rect x="70" y="50" width="9" height="14" rx="4" fill="#c79a6a"/></g><defs><clipPath id="{{ $uid }}"><circle cx="50" cy="50" r="50"/></clipPath></defs></svg>
@elseif(($slug ?? '') === 'enzo')
<svg viewBox="0 0 100 100" width="100%" height="100%" role="img" aria-label="Avatar Enzo" style="display: block"><circle cx="50" cy="50" r="50" fill="#2f9e6b"/><g clip-path="url(#{{ $uid }})"><path d="M20 100 Q22 80 38 76 L62 76 Q78 80 80 100 Z" fill="#d9d2c5"/><rect x="45" y="71" width="10" height="8" rx="3" fill="#00000000"/><path d="M30 100 L30 86 M70 100 L70 86" stroke="#b9b3a8" stroke-width="2"/><ellipse cx="28.5" cy="56" rx="4" ry="5" fill="#c68a5e"/><ellipse cx="71.5" cy="56" rx="4" ry="5" fill="#c68a5e"/>
<circle cx="50" cy="54" r="22" fill="#c68a5e"/>
<ellipse cx="41.5" cy="57" rx="2.6" ry="3.2" fill="#2a1f1a"/><ellipse cx="58.5" cy="57" rx="2.6" ry="3.2" fill="#2a1f1a"/>
<circle cx="42.4" cy="55.8" r="0.9" fill="#ffffff"/><circle cx="59.4" cy="55.8" r="0.9" fill="#ffffff"/>
<ellipse cx="36" cy="64" rx="3.6" ry="2.2" fill="#f08a9a" opacity="0.55"/><ellipse cx="64" cy="64" rx="3.6" ry="2.2" fill="#f08a9a" opacity="0.55"/>
<path d="M45 65 Q50 70 55 65" fill="none" stroke="#7a3b2e" stroke-width="2" stroke-linecap="round"/><circle cx="29" cy="50" r="4" fill="#2d1e16"/><circle cx="71" cy="50" r="4" fill="#2d1e16"/><circle cx="31" cy="44" r="4" fill="#2d1e16"/><circle cx="69" cy="44" r="4" fill="#2d1e16"/><path d="M26 46 Q27 22 50 22 Q73 22 74 46 Z" fill="#c79a6a"/><rect x="25" y="40" width="50" height="9" rx="4.5" fill="#a87d52"/><circle cx="50" cy="20" r="5" fill="#f3efe8"/></g><defs><clipPath id="{{ $uid }}"><circle cx="50" cy="50" r="50"/></clipPath></defs></svg>
@elseif(($slug ?? '') === 'cafu')
<svg viewBox="0 0 100 100" width="100%" height="100%" role="img" aria-label="Avatar Cafu" style="display: block"><circle cx="50" cy="50" r="50" fill="#d9902f"/><g clip-path="url(#{{ $uid }})"><path d="M20 100 Q22 80 38 76 L62 76 Q78 80 80 100 Z" fill="#121416"/><rect x="45" y="71" width="10" height="8" rx="3" fill="#00000000"/><circle cx="50" cy="90" r="5" fill="#d9902f"/><ellipse cx="28.5" cy="56" rx="4" ry="5" fill="#f5d0b0"/><ellipse cx="71.5" cy="56" rx="4" ry="5" fill="#f5d0b0"/>
<circle cx="50" cy="54" r="22" fill="#f5d0b0"/>
<ellipse cx="41.5" cy="57" rx="2.6" ry="3.2" fill="#2a1f1a"/><ellipse cx="58.5" cy="57" rx="2.6" ry="3.2" fill="#2a1f1a"/>
<circle cx="42.4" cy="55.8" r="0.9" fill="#ffffff"/><circle cx="59.4" cy="55.8" r="0.9" fill="#ffffff"/>
<ellipse cx="36" cy="64" rx="3.6" ry="2.2" fill="#f08a9a" opacity="0.55"/><ellipse cx="64" cy="64" rx="3.6" ry="2.2" fill="#f08a9a" opacity="0.55"/>
<path d="M45 65 Q50 70 55 65" fill="none" stroke="#7a3b2e" stroke-width="2" stroke-linecap="round"/><g fill="#b5713a"><circle cx="38" cy="61" r="0.9"/><circle cx="40.5" cy="62.5" r="0.9"/><circle cx="62" cy="61" r="0.9"/><circle cx="59.5" cy="62.5" r="0.9"/></g><path d="M28 48 Q28 30 50 30 Q72 30 72 48 L66 46 L62 50 L57 44 L52 50 L47 44 L42 50 L38 45 L33 49 Z" fill="#8a4b22"/><path d="M28 42 Q30 24 50 24 Q70 24 72 42 Q60 37 50 37 Q40 37 28 42 Z" fill="#24282d"/><path d="M66 40 Q78 38 82 44 Q74 46 68 45 Z" fill="#24282d"/><rect x="46" y="28" width="8" height="4" rx="2" fill="#d9902f"/></g><defs><clipPath id="{{ $uid }}"><circle cx="50" cy="50" r="50"/></clipPath></defs></svg>
@elseif(($slug ?? '') === 'natt')
<svg viewBox="0 0 100 100" width="100%" height="100%" role="img" aria-label="Avatar Natt" style="display: block"><circle cx="50" cy="50" r="50" fill="#d2557a"/><g clip-path="url(#{{ $uid }})"><path d="M24 56 Q22 28 50 27 Q78 28 76 56 L78 88 Q66 92 60 84 L40 84 Q34 92 22 88 Z" fill="#3b2418"/><path d="M20 100 Q22 80 38 76 L62 76 Q78 80 80 100 Z" fill="#f3efe8"/><rect x="45" y="71" width="10" height="8" rx="3" fill="#00000000"/><path d="M40 77 Q50 86 60 77" fill="none" stroke="#d2557a" stroke-width="2.2"/><ellipse cx="28.5" cy="56" rx="4" ry="5" fill="#eabf98"/><ellipse cx="71.5" cy="56" rx="4" ry="5" fill="#eabf98"/>
<circle cx="50" cy="54" r="22" fill="#eabf98"/>
<ellipse cx="41.5" cy="57" rx="2.6" ry="3.2" fill="#2a1f1a"/><ellipse cx="58.5" cy="57" rx="2.6" ry="3.2" fill="#2a1f1a"/>
<circle cx="42.4" cy="55.8" r="0.9" fill="#ffffff"/><circle cx="59.4" cy="55.8" r="0.9" fill="#ffffff"/>
<ellipse cx="36" cy="64" rx="3.6" ry="2.2" fill="#f08a9a" opacity="0.55"/><ellipse cx="64" cy="64" rx="3.6" ry="2.2" fill="#f08a9a" opacity="0.55"/>
<path d="M45 65 Q50 70 55 65" fill="none" stroke="#7a3b2e" stroke-width="2" stroke-linecap="round"/><path d="M38 53.5 L36.5 52 M40 52.8 L39.4 51" stroke="#2a1f1a" stroke-width="1.2" stroke-linecap="round"/><path d="M62 53.5 L63.5 52 M60 52.8 L60.6 51" stroke="#2a1f1a" stroke-width="1.2" stroke-linecap="round"/><path d="M27 54 Q27 30 50 30 Q73 30 73 54 Q70 44 63 41 Q60 47 52 45 Q46 40 41 46 Q35 42 30 48 Z" fill="#3b2418"/><path d="M66 32 L74 27 L74 37 Z M66 32 L60 25 L60 37 Z" fill="#f3efe8"/><circle cx="66" cy="32" r="2.4" fill="#d2557a"/></g><defs><clipPath id="{{ $uid }}"><circle cx="50" cy="50" r="50"/></clipPath></defs></svg>
@else
<span class="avatar-fallback">{{ strtoupper(substr($slug ?? '?', 0, 1)) }}</span>
@endif
</span>
