@extends('company.layout')
@section('title', 'Invoice details')
@section('content')
<div class="co-heading"><div><div class="kicker">FINANCE</div><h1>INV-{{ $invoice->id }}</h1>
  <p>{{ $invoice->school->name }} · {{ $invoice->package_name }}</p></div><a class="secondary" href="/company/invoices">All invoices</a></div>
<div class="panel">
  <p>Period {{ $invoice->period_start->format('d M Y') }} – {{ $invoice->period_end->format('d M Y') }}</p>
  <p>Due {{ $invoice->due_on->format('d M Y') }} · {{ ucfirst($invoice->status) }}</p>
  <h2>₹{{ number_format($invoice->balance, 2) }} outstanding</h2>
  <p class="muted">Invoice ₹{{ number_format($invoice->amount, 2) }} · Allocated ₹{{ number_format($invoice->paid_total, 2) }}</p>
</div>
<div class="panel"><h2>Payment allocations</h2>
  @forelse($invoice->allocations as $a)<p>Payment #{{ $a->payment_id }} · ₹{{ number_format($a->amount, 2) }} {{ $a->payment->voided_at ? '(voided)' : '' }}</p>
  @empty<p class="muted">No payments allocated.</p>@endforelse
</div>
@if($invoice->balance > 0 && \App\Support\CompanyPermissions::allows(auth()->user(), 'payments.record'))
<form class="panel filter" method="get"><label>Find payment reference<input name="q" value="{{ request('q') }}"></label><button class="primary">Search</button></form>
<form class="panel edit-form" method="post" action="/company/invoices/{{ $invoice->id }}/allocate">@csrf
  <label>Available payment<select name="payment_id" required><option value="">Select payment</option>
    @foreach($payments as $p)<option value="{{ $p->id }}">#{{ $p->id }} · {{ $p->reference ?: $p->paid_on->format('d M Y') }} · ₹{{ number_format((float) $p->amount - (float) $p->allocations_sum_amount, 2) }} available</option>@endforeach
  </select></label>
  <label>Amount to allocate (₹)<input name="amount" type="number" min="0.01" step="0.01" required></label>
  <button class="primary">Allocate payment</button>
</form>
@endif
@endsection
