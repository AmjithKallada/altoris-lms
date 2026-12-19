@extends('layouts.app')
@section('content')
<section class="platform-heading">
  <div><div class="section-kicker">PLATFORM</div><h2>Upgrade requests</h2><p class="sub">Review school package requests and schedule changes for the next payment date.</p></div>
</section>
@if(session('ok'))<div class="card">{{ session('ok') }}</div>@endif
<nav class="platform-actions" aria-label="Request status">
  @foreach(['pending' => 'Pending', 'resolved' => 'Resolved', 'all' => 'All requests'] as $value => $label)
    <a class="btn {{ $status === $value ? '' : 'alt' }}" href="/super/upgrades?status={{ $value }}">{{ $label }}</a>
  @endforeach
</nav>
@forelse($requests as $ticket)
  <article class="card">
    <h3>{{ $ticket->school?->name ?? 'School' }} · {{ $ticket->subject }}</h3>
    <p class="mut">Request #{{ $ticket->id }} · {{ $ticket->created_at->format('d M Y') }} · {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</p>
    <p>Current package · {{ $ticket->school?->package?->name ?? 'Unassigned' }}</p>
    @if($ticket->upgrade_approved_at)
      <p>{{ $ticket->upgrade_applied_at ? 'Applied' : 'Scheduled' }} · {{ $ticket->upgrade_effective_on?->format('d M Y') }}</p>
    @elseif($ticket->status !== 'resolved')
      <form method="post" action="/company/support/{{ $ticket->id }}/approve-upgrade" class="row">
        @csrf
        <input type="hidden" name="return_to" value="upgrades">
        <label class="f">Package to approve
          <select name="package_id" required>
            <option value="">Select package</option>
            @foreach($packages as $package)
              @if(!$ticket->requested_package_id || $ticket->requested_package_id == $package->id)
                <option value="{{ $package->id }}" @selected($ticket->requested_package_id == $package->id)>{{ $package->name }} · {{ $package->summary() }}</option>
              @endif
            @endforeach
          </select>
        </label>
        <button>Approve upgrade</button>
      </form>
      <p class="mut">Next payment date · {{ $ticket->school?->expires_on && $ticket->school->expires_on->gt(today()) ? $ticket->school->expires_on->format('d M Y') : 'Today' }}</p>
    @endif
  </article>
@empty
  <div class="card">No {{ $status === 'all' ? '' : $status }} upgrade requests found.</div>
@endforelse
{{ $requests->links() }}
@endsection
