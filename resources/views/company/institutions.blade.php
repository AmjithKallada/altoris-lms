@extends('company.layout')
@section('title', 'Institutions')
@section('content')
<div class="co-heading"><div><div class="kicker">SALES</div><h1>Institutions</h1><p>Find schools, colleges and tuition centres.</p></div>
@if(\App\Support\CompanyPermissions::allows(auth()->user(), 'institutions.create'))<a class="primary" href="/company/institutions/create">Add institution</a>@endif</div>
<form class="panel filter" method="get">
  <label>Institution name<input name="q" value="{{ request('q') }}" maxlength="120" placeholder="Search name"></label>
  <label>Type<select name="type"><option value="">All types</option>@foreach(['school','college','tuition'] as $type)<option value="{{ $type }}" @selected(request('type') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></label>
  <button class="primary">Search</button><a class="secondary" href="/company/institutions">Reset</a>
</form>
<div class="panel"><div class="table-scroll"><table><thead><tr><th>Institution</th><th>Type</th><th>Package</th><th>Status</th></tr></thead><tbody>
@forelse($schools as $s)<tr><td><strong>{{ $s->name }}</strong><small>#{{ $s->id }}</small></td><td>{{ ucfirst($s->institution_type ?? 'school') }}</td><td>{{ $s->package->name ?? 'Unassigned' }}</td><td>{{ !$s->active ? 'Suspended' : ($s->expires_on && $s->expires_on->lt(today()) ? 'Expired' : 'Active') }}</td></tr>
@empty<tr><td colspan="4">No institutions found.</td></tr>@endforelse
</tbody></table></div>@include('company._pages', ['items' => $schools])</div>
@endsection
