@extends('layouts.app')
@section('content')
<section class="platform-heading">
  <div><div class="section-kicker">PLATFORM OVERVIEW</div><h2>Platform dashboard</h2><p class="sub">Monitor institutions, enrollment and billing across the platform.</p></div>
  <div class="platform-actions"><a class="btn alt" href="/company">Company workspace</a><a class="btn alt" href="/super/packages">Manage packages</a><a class="btn" href="/super/schools">School directory</a></div>
</section>
<div class="card platform-heading">
  <div><h3>Website and sales</h3><p class="mut">Manage contact enquiries and view public pages.</p></div>
  <div class="platform-actions">
    <a class="btn" href="/company/leads">Sales leads</a>
    <a class="btn alt" href="/super/website">Edit website content</a>
    <a class="btn alt" href="/about">About us</a>
    <a class="btn alt" href="/contact">Contact us</a>
  </div>
</div>
<div class="card platform-heading">
  <div><h3>Upgrade requests</h3><p class="mut">{{ $upgradeCount }} pending request(s)</p></div>
  <a class="btn" href="/super/upgrades">Review requests</a>
</div>
<div class="platform-metrics">
  @foreach([['Schools', $total, 'class'], ['Active', $active, 'check'], ['Students', $studentTotal, 'users'], ['Est. monthly revenue', '₹'.number_format($mrr), 'rupee']] as [$label, $value, $icon])
    <div class="platform-metric"><span class="platform-icon"><svg class="i"><use href="#i-{{ $icon }}"/></svg></span><div><small>{{ $label }}</small><strong>{{ is_numeric($value) ? number_format($value) : $value }}</strong></div></div>
  @endforeach
</div>
@include('super._analytics')
<div class="platform-heading"><div><div class="section-kicker">ACTION REQUIRED</div><h3>Billing &amp; support alerts</h3></div></div>
<div class="platform-metrics">
  <a class="platform-metric" href="/company/invoices?status=overdue"><div><small>Overdue invoices</small><strong>{{ number_format($billing['overdue']) }} · ₹{{ number_format($billing['overdueAmount']) }}</strong></div></a>
  <a class="platform-metric" href="/company/invoices?status=upcoming"><div><small>Due within 7 days</small><strong>{{ number_format($billing['upcoming']) }}</strong></div></a>
  <a class="platform-metric" href="/super/schools?status=renewing"><div><small>Expiring in 30 days</small><strong>{{ number_format($renewalCount) }}</strong></div></a>
  <a class="platform-metric" href="/company/support?type=complaint"><div><small>Unresolved complaints</small><strong>{{ $insights['openComplaints'] }}</strong></div></a>
</div>
<div class="card">
  <div class="platform-heading"><div><h3>Billing position</h3><p class="mut">Outstanding ₹{{ number_format($billing['outstanding'], 2) }} across {{ $billing['open'] }} open invoices.</p></div>
    <a class="btn alt" href="/company/invoices">Manage invoices</a></div>
  <p class="mut">{{ $insights['unanswered'] }} unresolved complaints without a response.
    Average first response in the last 30 days
    <b>{{ $insights['responseMinutes'] === null ? 'No responses yet' : $insights['responseMinutes'].' minutes' }}</b>.</p>
  @if($renewals->isNotEmpty())
    <h4>Upcoming expiries</h4>
    <div class="status-links">@foreach($renewals as $s)<a href="/super/schools?q={{ urlencode($s->name) }}"><span>{{ $s->name }}</span><b>{{ $s->expires_on->format('d M Y') }}</b></a>@endforeach</div>
  @endif
</div>
<div class="card">
  <h3>Revenue by package &amp; institution type</h3><p class="mut">Allocated receipts this month, grouped by invoice snapshots.</p>
  <div class="tw"><table><thead><tr><th>Package</th><th>Institution type</th><th>Received</th></tr></thead><tbody>
    @forelse($insights['revenue'] as $row)<tr><td>{{ $row->package_name }}</td><td>{{ ucfirst($row->institution_type) }}</td><td>₹{{ number_format($row->total, 2) }}</td></tr>
    @empty<tr><td colspan="3">No allocated receipts this month.</td></tr>@endforelse
  </tbody></table></div>
  <p class="mut">Unallocated receipts this month: ₹{{ number_format($insights['unallocated'], 2) }} · <a href="/company/invoices">Allocate to invoices</a></p>
</div>
<div class="card platform-status">
  <div class="platform-heading"><div><div class="section-kicker">FINANCE</div><h3>Platform payments</h3></div><a class="btn alt" href="/company/payments">Open payment ledger</a></div>
  <div class="status-links"><div>Received overall <b>₹{{ number_format($paymentsReceived, 2) }}</b></div><div>Received this month <b>₹{{ number_format($paymentsThisMonth, 2) }}</b></div></div>
</div>
<div class="card platform-status">
  <h3>Institution status</h3>
  <div class="status-links">
    @foreach([['Active', $active, 'active'], ['Expired', $expired, 'expired'], ['Suspended', $suspended, 'suspended']] as [$label, $count, $status])
      <a href="/super/schools?status={{ $status }}"><span>{{ $label }}</span><b>{{ number_format($count) }}</b><span aria-hidden="true">→</span></a>
    @endforeach
  </div>
</div>
<div class="platform-heading"><div><div class="section-kicker">DIRECTORY</div><h3>Recently added schools</h3></div><a class="btn alt" href="/super/schools">View all schools</a></div>
<div class="card platform-table-wrap">
  @include('super._table', ['rows' => $recent, 'manage' => false])
</div>
@endsection
