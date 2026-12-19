@extends('layouts.app')
@section('content')
<h2>Feedback &amp; support</h2><p class="sub">Track requests and responses for your institution and its classes.</p>
<form class="card row" method="get"><label class="f">Filter by class<select name="classroom"><option value="">All feedback</option>
  @foreach($classes as $c)<option value="{{ $c->id }}" @selected((string) $classId === (string) $c->id)>{{ $c->name }}</option>@endforeach
</select></label><button>Filter</button><a class="btn alt" href="/feedback">Clear</a></form>
<div class="card"><details @if($errors->any()) open @endif><summary>Submit feedback</summary>
  @include('feedback._form')</details></div>
@include('feedback._list')
@endsection
