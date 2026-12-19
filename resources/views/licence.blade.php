@extends('layouts.app')
@section('content')
<h2>Licence and package</h2>
@if(session('ok'))<div class="card">{{ session('ok') }}</div>@endif
@foreach($errors->all() as $error)<div class="err">{{ $error }}</div>@endforeach
<div class="card">
  <h3>Current package</h3>
  <p>{{ $s->package?->name ?? 'Unassigned' }}</p>
  @if($s->expires_on)
    @php($days = (int) today()->diffInDays($s->expires_on, false))
    <p>Expiry date · {{ $s->expires_on->format('d M Y') }}</p>
    <p>{{ $days < 0 ? 'Expired '.abs($days).' day(s) ago' : ($days === 0 ? 'Expires today' : $days.' day(s) remaining') }}</p>
  @else
    <p>No expiry date set.</p>
  @endif
  @if($upgrade)<p>Latest request · {{ $upgrade->subject }} · {{ ucfirst(str_replace('_', ' ', $upgrade->status)) }}</p>@endif
  @if($upgrade?->upgrade_effective_on)
    <p>{{ $upgrade->upgrade_applied_at ? 'Upgrade effective' : 'Upgrade scheduled for' }} · {{ $upgrade->upgrade_effective_on->format('d M Y') }}</p>
  @endif
  @if($packages->isNotEmpty())
    <form method="post" action="/settings/package-request" class="row">@csrf
      <input type="hidden" name="return_to" value="licence">
      <label class="f">Request a package
        <select name="package_id" required>
          <option value="">Select package</option>
          @foreach($packages as $package)
            <option value="{{ $package->id }}">{{ $package->name }} · {{ $package->summary() }}</option>
          @endforeach
        </select>
      </label>
      <button>Request upgrade</button>
    </form>
  @endif
  <p class="mut">Approved upgrades start on the next payment date and extend the licence by the new package’s billing period.</p>
</div>
@endsection
