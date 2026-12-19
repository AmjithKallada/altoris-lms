@extends('layouts.app')
@section('content')
<h2>{{ auth()->user()->role === 'teacher' ? 'My '.\App\Support\Lbl::t('classes') : \App\Support\Lbl::t('classes') }}</h2><p class="sub">Open a class to view its dashboard, timetable, attendance and learning records.</p>
<div class="cgrid">@forelse($classes as $c)
<a href="/classes/{{ $c->id }}" class="cls" style="--h:{{ crc32($c->name) % 360 }}"><div class="ctop"><span class="nm">{{ $c->name }}</span></div>
<div class="bd"><div><span class="chip"><svg class="i"><use href="#i-users"/></svg> {{ $c->students_count }} / {{ $c->capacity }} students</span> @if($c->fee_amount)<span class="chip ok">₹{{ number_format($c->fee_amount) }} fee</span>@endif</div>
<div>@if($c->teacher)@include('partials.avatar', ['n' => $c->teacher->name, 'ini' => 1])Class teacher · {{ $c->teacher->name }}@else<span class="mut">Class teacher unassigned</span>@endif</div><span class="go">Open class →</span></div></a>
@empty<div class="card mut">No @tl('classes') yet.@if(auth()->user()->isAdmin()) Add your first @tl('class') below.@endif</div>@endforelse</div>
@if(auth()->user()->isAdmin())
<form class="card" method="post" action="/classes">@csrf
<h3>New @tl('class')</h3><div class="row">
<label class="f">Name<input name="name" placeholder="e.g. @t('class_example')" required></label>
<label class="f">Capacity<input name="capacity" type="number" min="1" step="1" placeholder="e.g. 30" required></label>
<label class="f">Assign @tl('teacher')<select name="teacher_id"><option value="">Unassigned</option>@foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></label>
<label class="f">Fee ₹ (optional)<input name="fee_amount" type="number" min="0" step="0.01"></label>
</div><button>+ Add @tl('class')</button></form>@endif
@endsection
