@extends('company.layout')
@section('title', 'Platform payments')
@section('content')
<div class="co-heading"><div><div class="kicker">FINANCE</div><h1>Platform payments</h1><p>Payments received from institutions for platform subscriptions.</p></div>
<div class="total-pill">Total received <strong>₹{{ number_format($total, 2) }}</strong></div></div>
@if($canRecord)
<details class="panel" @if($errors->any() && old('amount') !== null) open @endif><summary>Record a payment</summary>
<form class="edit-form" method="post" action="/company/payments">@csrf
  @include('company._picker')
  <div class="form-grid">
    <label>Amount (₹)<input name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}" required></label>
    <label>Received on<input name="paid_on" type="date" max="{{ today()->toDateString() }}" value="{{ old('paid_on', today()->toDateString()) }}" required></label>
    <label>Method<select name="method">@foreach(['bank','upi','cash','card','cheque','other'] as $m)<option value="{{ $m }}" @selected(old('method') === $m)>{{ strtoupper($m) }}</option>@endforeach</select></label>
    <label>Reference (optional)<input name="reference" maxlength="100" value="{{ old('reference') }}"></label>
  </div>
  <label>Note (optional)<textarea name="note" maxlength="1000">{{ old('note') }}</textarea></label>
  <button class="primary">Record payment</button>
</form></details>
@endif
<form class="panel filter" method="get"><label>Search institution or reference<input name="q" value="{{ request('q') }}" maxlength="120"></label><button class="primary">Search</button><a class="secondary" href="/company/payments">Reset</a></form>
<div class="panel"><div class="table-scroll"><table><thead><tr><th>Institution</th><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th><th>Recorded by</th><th>Status</th></tr></thead><tbody>
@forelse($payments as $p)<tr><td>{{ $p->school->name }}@if($p->note)<small>{{ $p->note }}</small>@endif</td><td>{{ $p->paid_on->format('d M Y') }}</td><td>₹{{ number_format($p->amount, 2) }}</td><td>{{ strtoupper($p->method) }}</td><td>{{ $p->reference ?: '—' }}</td><td>{{ $p->recorder->name ?? 'Former employee' }}</td>
<td>@if($p->voided_at)Voided<small>{{ $p->void_reason }}</small>@elseif($canRecord)<details><summary>Received · Void</summary>
<form class="edit-form void-form" method="post" action="/company/payments/{{ $p->id }}/void">@csrf<label>Reason<input name="reason" required maxlength="255"></label><button class="secondary">Confirm void</button></form>
</details>@else Received @endif</td></tr>
@empty<tr><td colspan="7">No payments recorded.</td></tr>@endforelse
</tbody></table></div>@include('company._pages', ['items' => $payments])</div>
@endsection
