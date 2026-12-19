@php($__sz = $size ?? ($school->emblem_size ?: 64))@php($__palette = \App\Support\SchoolPalette::make($school->brand_color ?? null))@php($__bc = $__palette['color'])@php($__id = 'e'.uniqid())
@if($school->emblem)<img src="{{ $school->emblem }}" alt="" style="width:{{ $__sz }}px;height:{{ $__sz }}px;object-fit:contain">
@else<svg width="{{ $__sz }}" height="{{ $__sz }}" viewBox="0 0 100 100" role="img" aria-label="{{ $school->name }}"><defs><linearGradient id="{{ $__id }}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{{ $__bc }}"/><stop offset="1" stop-color="{{ $__bc }}" stop-opacity=".72"/></linearGradient></defs>
<circle cx="50" cy="50" r="48" fill="url(#{{ $__id }})"/><circle cx="50" cy="50" r="41" fill="none" stroke="#fff" stroke-opacity=".7" stroke-width="2"/>
<path d="M27 66c8-4 16-4 23 1 7-5 15-5 23-1V36c-8-4-16-4-23 1-7-5-15-5-23-1z" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="2"/>
<text x="50" y="62" text-anchor="middle" font-size="40" font-weight="800" fill="{{ $__palette['on'] }}" font-family="Nunito,Arial,sans-serif">{{ mb_strtoupper(mb_substr($school->name, 0, 1)) }}</text></svg>@endif
