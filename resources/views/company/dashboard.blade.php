@extends('company.layout')
@section('title', 'Company overview')
@section('content')
<div class="co-heading"><div><div class="kicker">COMPANY OVERVIEW</div><h1>Workspace dashboard</h1><p>Your institution, finance and support activity in one place.</p></div></div>
<div class="metric-grid">
  @if(isset($newLeads))<a class="metric" href="/company/leads"><small>New sales leads</small><strong>{{ number_format($newLeads) }}</strong></a>@endif
  @if(isset($institutions))
    <a class="metric" href="/company/institutions"><small>Institutions</small><strong>{{ number_format($institutions) }}</strong></a>
    <a class="metric" href="/company/institutions"><small>Active institutions</small><strong>{{ number_format($active) }}</strong></a>
  @endif
  @if(isset($received))
    <a class="metric" href="/company/payments"><small>Platform payments received</small><strong>₹{{ number_format($received, 2) }}</strong></a>
    <a class="metric" href="/company/payments"><small>Received this month</small><strong>₹{{ number_format($month, 2) }}</strong></a>
  @endif
  @if(isset($open))
    <a class="metric" href="/company/support?type=complaint"><small>Unresolved complaints</small><strong>{{ number_format($open) }}</strong></a>
    <a class="metric" href="/company/support?type=praise"><small>Praises logged</small><strong>{{ number_format($praises) }}</strong></a>
  @endif
</div>
<section class="panel"><h2>Recent activity</h2>
  @forelse($activity as $item)
    <div class="activity"><div><strong>{{ $item->description }}</strong><small>{{ $item->actor->name ?? 'System' }} · {{ $item->created_at->format('d M Y, H:i') }}</small></div></div>
  @empty<p class="muted">No activity to display yet.</p>@endforelse
</section>
@endsection
