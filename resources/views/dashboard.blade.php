@extends('layouts.app')
@section('content')
@php($ro = auth()->user()->role)@php($isFee = isset($out))
@php($wk = collect($week)->pluck('p'))@php($att7 = \App\Support\Chart::area($wk->all(), 560, 180, 16, 100))@php($attSp = \App\Support\Chart::area($wk->all(), 160, 42, 4, 100))
@php($wkAvg = $wk->filter(fn($x) => $x !== null)->count() ? round($wk->filter(fn($x) => $x !== null)->avg()) : null)

<section class="hero2 dashboard-hero">
<img class="dashboard-campus" src="/art/campus.svg" alt="" aria-hidden="true">
<div class="hz"><div>
<span class="eyebrow">{{ now()->format('l, d F') }}</span><h1 id="greet">Hello</h1>
<p>{{ count($todo) ? count($todo).' '.(count($todo) == 1 ? 'thing needs' : 'things need').' your attention today.' : "You're all caught up — nothing needs attention right now." }}</p>
<div class="hbtns">@if($ro !== 'accountant')<a class="btn white" href="/classes"><svg class="i"><use href="#i-cal"/></svg> Take attendance</a>@endif
@if($isFee)<a class="btn glass" href="/fees"><svg class="i"><use href="#i-rupee"/></svg> Collect a fee</a>@endif
@if($ro !== 'accountant')<a class="btn glass" href="/classes"><svg class="i"><use href="#i-users"/></svg> Add students</a>@endif</div></div>
</div></section>
@if($ro === 'admin')
<div class="card automation-entry"><div><span class="section-kicker">AUTOMATION STUDIO</span><h3>Review smart reminders and draft messages</h3>
  <p class="mut">Find upcoming tasks and prepare family communications for review.</p></div>
  <a class="btn" href="/assistant">Open studio →</a></div>
@endif

@foreach($notices as $n)<div class="card notice n-{{ $n->type }}"><span class="ni">{{ ['info' => '📢', 'important' => '⚠️', 'maintenance' => '🛠️'][$n->type] }}</span><div style="flex:1;min-width:0"><b>{{ $n->title }}</b>
<div class="mut">{{ \Illuminate\Support\Str::limit($n->body, 180) }} <a href="/announcements">Read more</a></div><small class="mut">{{ $n->school_id ? 'From your school' : 'From ALTIORA' }} · {{ $n->created_at->diffForHumans() }}</small></div><button class="alt sm dis" data-id="{{ $n->id }}">Dismiss</button></div>
@endforeach

<div class="section-heading"><div><span class="section-kicker">LIVE WORKSPACE</span><h2>Campus overview</h2></div><span class="section-date">{{ now()->format('d M Y') }}</span></div>
<div class="kpis">
<div class="kpi"><small><span class="ic c4"><svg class="i"><use href="#i-users"/></svg></span>Students</small><b data-count="{{ $students }}">0</b><span class="dl">across {{ $classes }} @tl('classes')</span></div>
@if($ro !== 'accountant')
<div class="kpi"><small><span class="ic c2"><svg class="i"><use href="#i-check"/></svg></span>Attendance today</small><b @if($att !== null) data-count="{{ $att }}" data-suf="%" @endif>{{ $att === null ? '—' : '0%' }}</b>
<svg class="sp2" viewBox="0 0 160 42" preserveAspectRatio="none"><path d="{{ $attSp['line'] }}" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" vector-effect="non-scaling-stroke"/></svg></div>
@endif
@if($isFee)
@php($paySp = \App\Support\Chart::area($paySpark, 160, 42, 4))
<div class="kpi"><small><span class="ic c1"><svg class="i"><use href="#i-rupee"/></svg></span>Collected this month</small><b data-count="{{ $month }}" data-pre="₹">₹0</b>
<svg class="sp2" viewBox="0 0 160 42" preserveAspectRatio="none"><path d="{{ $paySp['line'] }}" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" vector-effect="non-scaling-stroke"/></svg></div>
<div class="kpi"><small><span class="ic c3"><svg class="i"><use href="#i-alert"/></svg></span>Outstanding</small><b data-count="{{ $out }}" data-pre="₹">₹0</b><span class="dl">@if($overdue)<span class="chip warn">{{ $overdue }} overdue</span>@else All fees on track @endif</span></div>
@else
<div class="kpi"><small><span class="ic c1"><svg class="i"><use href="#i-class"/></svg></span>@t('classes')</small><b data-count="{{ $classes }}">0</b><span class="dl">assigned to you</span></div>
<div class="kpi"><small><span class="ic c3"><svg class="i"><use href="#i-star"/></svg></span>Stars this month</small><b data-count="{{ collect($stars)->sum('p') }}">0</b><span class="dl">given to your students</span></div>
@endif
</div>

@if(isset($analytics))
  @include('partials.dashboard-analytics')
@endif

<div class="two"><div>
@if($ro !== 'accountant')
@if($ro !== 'admin')
<div class="card"><div class="row" style="margin-top:0"><h3 style="margin:0;margin-right:auto">Attendance · last 7 days</h3>@if($wkAvg !== null)<span class="chip ok">avg {{ $wkAvg }}%</span>@endif</div>
<svg class="chart" viewBox="0 0 560 180"><defs><linearGradient id="ag" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="currentColor" stop-opacity=".30"/><stop offset="1" stop-color="currentColor" stop-opacity="0"/></linearGradient></defs>
@foreach([25, 50, 75, 100] as $g)<line class="gl" x1="14" x2="546" y1="{{ round(180 - 16 - (180 - 32) * $g / 100, 1) }}" y2="{{ round(180 - 16 - (180 - 32) * $g / 100, 1) }}"/>@endforeach
<path d="{{ $att7['area'] }}" fill="url(#ag)"/><path d="{{ $att7['line'] }}" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"/>
@foreach($att7['pts'] as $p)<circle cx="{{ $p[0] }}" cy="{{ $p[1] }}" r="5"/>@endforeach</svg>
<div class="xl">@foreach($week as $w)<span>{{ $w['l'] }}<br><b style="color:var(--ink)">{{ $w['p'] === null ? '–' : $w['p'].'%' }}</b></span>@endforeach</div></div>
@endif

<h3>My @tl('classes')</h3><div class="cgrid">@forelse($tiles as $c)
<a href="/classes/{{ $c->id }}" class="cls" style="--h:{{ crc32($c->name) % 360 }}"><div class="ctop"><span class="nm">{{ $c->name }}</span></div>
<div class="bd"><div class="mut">{{ $c->students_count }} students</div>@if($c->att === null)<span class="chip warn">Attendance not marked</span>@else<span class="chip ok">✓ {{ $c->att }}% present today</span>@endif</div></a>
@empty<div class="card empty" style="grid-column:1/-1"><h3>No @tl('classes') yet</h3><p>Create your first @tl('class') to start taking attendance.</p>@if($ro === 'admin')<a class="btn" href="/classes">Create @tl('class')</a>@endif</div>@endforelse</div>
@endif

@isset($recent)<div class="card"><div class="row" style="margin-top:0"><h3 style="margin:0;margin-right:auto">Recent payments</h3><a class="btn alt sm" href="/fees">View all</a></div><div class="tw"><table>
@forelse($recent as $p)<tr><td><div class="who">@include('partials.avatar', ['n' => $p->student->name])<span>{{ $p->student->name }}</span></div></td><td class="mut">{{ $p->fee->title }}</td><td><b>₹{{ number_format($p->amount) }}</b></td><td><a href="{{ URL::signedRoute('receipt', $p) }}" target="_blank">{{ $p->receipt_no }}</a></td></tr>
@empty<tr><td class="mut">No payments yet.</td></tr>@endforelse</table></div></div>@endisset
</div><div>
<div class="card todo"><h3>To-do</h3>@forelse($todo as $t)<a href="{{ $t['u'] }}"><span class="ti"><svg class="i"><use href="#i-{{ $t['k'] }}"/></svg></span>{{ $t['t'] }}</a>
@empty<p class="mut" style="margin:0">🎉 You’re all caught up!</p>@endforelse</div>
@if($isFee)
@php($segs = \App\Support\Chart::donut([['v' => $collected, 'c' => '#10b981', 'l' => 'Collected'], ['v' => $pendingAmt, 'c' => '#818cf8', 'l' => 'Due soon'], ['v' => $overdueAmt, 'c' => '#ef4444', 'l' => 'Overdue']]))
@php($pct = $billed > 0 ? round($collected * 100 / $billed) : 0)
<div class="card"><h3>Fee collection</h3><div class="donut"><svg width="170" height="170" viewBox="0 0 120 120"><circle class="tr" cx="60" cy="60" r="48"/>
@foreach($segs as $sg)@if($sg['pct'] > 0)<circle cx="60" cy="60" r="48" pathLength="100" stroke="{{ $sg['c'] }}" stroke-dasharray="{{ max($sg['pct'] - .6, 0) }} {{ 100 - max($sg['pct'] - .6, 0) }}" stroke-dashoffset="{{ -$sg['off'] }}"/>@endif
@endforeach</svg><div class="ct"><b>{{ $pct }}%</b><small>collected</small></div></div>
<div class="lg">@foreach($segs as $sg)<div><i style="background:{{ $sg['c'] }}"></i>{{ $sg['l'] }}<b>₹{{ number_format($sg['v']) }}</b></div>@endforeach</div>
<a class="btn alt sm" style="margin-top:14px;width:100%" href="/fees">Open fees</a></div>
@endif
<div class="card"><h3>⭐ Stars this month</h3>@forelse($stars as $s)<div class="lb"><span class="rk">{{ $loop->iteration }}</span>@include('partials.avatar', ['n' => $s['n']])<b>{{ $s['n'] }}</b><span class="pts">{{ $s['p'] }} ⭐</span></div>
@empty<p class="mut" style="margin:0">Give stars from a class page to see your top students here.</p>@endforelse</div>
</div></div>
@push('js')<script>$('.dis').click(function(){const c=$(this).closest('.notice');post('/announcements/'+$(this).data('id')+'/read',{},()=>c.slideUp(200))});const h=new Date().getHours();$('#greet').text((h<12?'Good morning':h<17?'Good afternoon':'Good evening')+', '+@json(explode(' ', auth()->user()->name)[0]))</script>@endpush
@endsection
