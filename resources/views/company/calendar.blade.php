@extends('company.layout')
@section('title', 'Payment calendar')
@section('content')
<div class="co-heading">
  <div><div class="kicker">FINANCE</div><h1>Payment calendar</h1><p>Review subscription invoice due dates and payments received by day.</p></div>
  <a class="secondary" href="/company/invoices">Subscription invoices</a>
</div>
@include('partials.calendar', ['endpoint' => '/company/invoices/calendar/events'])
@endsection
