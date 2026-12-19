@extends('company.layout')
@section('title', 'Subscription invoices')
@section('content')
<div class="co-heading"><div><div class="kicker">FINANCE</div><h1>Subscription invoices</h1><p>Calendar billing periods and allocated receipts.</p></div>
  @if(\App\Support\CompanyPermissions::allows(auth()->user(), 'payments.record'))
  <form method="post" action="/company/invoices/generate" onsubmit="return confirmForm(event, 'Generate current-period invoices for eligible institutions? Existing invoices will be kept.')">@csrf<button class="primary">Generate current invoices</button></form>
  @endif
</div>
<div class="metric-grid">
  <div class="metric"><small>Outstanding</small><strong>₹{{ number_format($summary['outstanding'], 2) }}</strong></div>
  <div class="metric"><small>Overdue</small><strong>₹{{ number_format($summary['overdueAmount'], 2) }}</strong></div>
  <div class="metric"><small>Due within 7 days</small><strong>{{ $summary['upcoming'] }}</strong></div>
</div>
<p class="muted">Generation uses the current calendar month or year, snapshots the current package price and sets payment due in 7 days. Existing invoices are unchanged. Allocate recorded payments from each invoice.</p>
<form class="panel filter" method="get"><label>Institution<input name="q" value="{{ request('q') }}"></label>
  <label>Status<select name="status"><option value="">All</option>@foreach(['open','overdue','upcoming','paid'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></label>
  <button class="primary">Filter</button><a class="secondary" href="/company/invoices">Reset</a>
</form>
<div class="panel"><div class="table-scroll"><table><thead><tr><th>Invoice</th><th>Institution</th><th>Due</th><th>Amount</th><th>Balance</th><th>Status</th></tr></thead><tbody>
@forelse($invoices as $i)<tr><td><a href="/company/invoices/{{ $i->id }}">INV-{{ $i->id }}</a><small>{{ $i->package_name }}</small></td><td>{{ $i->school->name }}</td>
<td>{{ $i->due_on->format('d M Y') }}</td><td>₹{{ number_format($i->amount, 2) }}</td><td>₹{{ number_format($i->balance, 2) }}</td><td>{{ ucfirst($i->status) }}</td></tr>
@empty<tr><td colspan="6">No invoices found.</td></tr>@endforelse
</tbody></table></div>@include('company._pages', ['items' => $invoices])</div>
@endsection
