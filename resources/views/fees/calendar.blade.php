@extends('layouts.app')
@section('content')
<div class="row">
  <div style="margin-right:auto"><h2>Fees &amp; Payments calendar</h2><p class="sub" style="margin:0">Review student fee due dates and recorded payments by day.</p></div>
  <a class="btn alt" href="/fees">← Fees &amp; Payments</a>
</div>
@include('partials.calendar', ['endpoint' => '/fees/calendar/events'])
@endsection
