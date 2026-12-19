@extends('company.layout')
@section('title', 'Sales leads')
@section('content')
<div class="co-heading"><div><div class="kicker">SALES</div><h1>Sales leads</h1><p>Contact enquiries and institution conversions.</p></div></div>
<form class="panel filter" method="get">
  <label>Status<select name="status"><option value="">All statuses</option>
    @foreach(['new','contacted','converted'] as $value)<option value="{{ $value }}" @selected($status === $value)>{{ ucfirst($value) }}</option>@endforeach
  </select></label>
  <button class="primary">Filter</button><a class="secondary" href="/company/leads">Reset</a>
</form>
<div class="panel table-scroll">
<table>
  <thead><tr><th>Lead</th><th>Enquiry</th><th>Status</th><th>Converted by</th><th>Actions</th></tr></thead>
  <tbody>
  @forelse($leads as $lead)
    <tr>
      <td><strong>{{ $lead->name }}</strong><small>{{ $lead->email }}</small>
        <small>{{ $lead->phone ?: 'No phone' }}</small><small>{{ $lead->institution }}</small>
        <small>{{ $lead->created_at->format('d M Y H:i') }}</small></td>
      <td style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $lead->message }}</td>
      <td>{{ ucfirst($lead->status) }}</td>
      <td>@if($lead->status === 'converted')
        {{ $lead->converter?->name ?? 'Former employee' }}<small>{{ $lead->converted_at?->format('d M Y H:i') }}</small>
        <small>{{ $lead->school?->name }}</small>
      @else — @endif</td>
      <td>
      @if(\App\Support\CompanyPermissions::allows(auth()->user(), 'leads.manage') && $lead->status !== 'converted')
        @if($lead->status === 'new')
          <form method="post" action="/company/leads/{{ $lead->id }}/contacted">@csrf<button class="secondary">Mark contacted</button></form>
        @endif
        @if(\App\Support\CompanyPermissions::allows(auth()->user(), 'institutions.create'))
        <details><summary>Convert lead</summary>
          <form class="edit-form" method="post" action="/company/leads/{{ $lead->id }}/convert">@csrf
            <label>Institution name<input name="school" value="{{ $lead->institution }}" required maxlength="120"></label>
            <label>Institution type<select name="type">@foreach(['school','college','tuition'] as $type)<option value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select></label>
            <label>Admin name<input name="name" value="{{ $lead->name }}" required></label>
            <label>Admin email<input type="email" name="email" value="{{ $lead->email }}" required></label>
            <label>Admin password<input type="password" name="password" minlength="12" autocomplete="new-password" required></label>
            <label>Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            <label>Package<select name="package_id"><option value="">Unassigned</option>
              @foreach($packages as $package)<option value="{{ $package->id }}">{{ $package->name }}</option>@endforeach
            </select></label>
            <label>Expires on<input type="date" name="expires_on"></label>
            <button class="primary">Create institution and convert</button>
          </form>
        </details>
        @endif
      @endif
      </td>
    </tr>
  @empty<tr><td colspan="5">No leads found.</td></tr>@endforelse
  </tbody>
</table>
</div>
{{ $leads->links() }}
@endsection
