@extends('layouts.app')
@push('styles')<link rel="stylesheet" href="/css/staff-directory.css?v=1">@endpush
@section('content')
<div class="staff-heading"><div><div class="staff-kicker">Institution administration</div><h2>Staff &amp; roles</h2>
  <p class="sub">Manage staff accounts and the access each role provides.</p></div>
  <a class="btn" href="#add-staff" data-open-staff>Add staff</a>
</div>
<div class="staff-role-grid">
  @foreach($roles as $key => $definition)
  <a class="staff-role-card {{ $role === $key ? 'selected' : '' }}" href="/teachers?role={{ $key }}">
    <span class="staff-role-label">{{ $definition['label'] }}</span><strong>{{ $counts[$key] ?? 0 }}</strong>
    <small>{{ $definition['description'] }}</small>
  </a>
  @endforeach
</div>
<section class="card staff-directory">
  <div class="staff-heading"><div><div class="staff-kicker">Directory</div><h3>Staff accounts</h3></div></div>
  <form class="staff-filters" action="/teachers" method="get">
    <label class="f">Search name or email<input name="q" value="{{ $q }}" maxlength="120" placeholder="Search staff"></label>
    <label class="f">Role<select name="role"><option value="">All roles</option>
      @foreach($roles as $key => $definition)<option value="{{ $key }}" @selected($role === $key)>{{ $definition['label'] }}</option>@endforeach
    </select></label>
    <button type="submit">Filter</button><a class="btn alt" href="/teachers">Clear</a>
  </form>
  <div class="staff-table-wrap"><table><thead><tr><th>Staff member</th><th>Role</th><th>Access</th><th><span class="staff-sr">Actions</span></th></tr></thead>
    <tbody>
    @forelse($users as $u)
      <tr><td data-label="Staff member"><b>{{ $u->name }}</b>@if($u->id === auth()->id()) <span class="chip">You</span>@endif<small>{{ $u->email }}</small></td>
        <td data-label="Role"><span class="staff-badge">{{ $roles[$u->role]['label'] }}</span></td>
        <td data-label="Access" class="staff-access">{{ $roles[$u->role]['description'] }}</td>
        <td data-label="Actions"><a class="btn alt sm" href="/teachers/{{ $u->id }}/edit">Edit</a></td></tr>
    @empty
      <tr><td colspan="4" class="staff-empty">No staff accounts match your filters. <a href="/teachers">Clear filters</a></td></tr>
    @endforelse
    </tbody>
  </table></div>
  <div class="staff-pagination"><span>Showing {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} of {{ $users->total() }}</span>
    <div>@if($users->previousPageUrl())<a class="btn alt sm" href="{{ $users->previousPageUrl() }}">Previous</a>@endif
    @if($users->nextPageUrl())<a class="btn alt sm" href="{{ $users->nextPageUrl() }}">Next</a>@endif</div></div>
</section>
<details class="card staff-create" id="add-staff" @if($errors->any() && old('form_context') === 'create') open @endif>
  <summary>Add a staff account</summary>
  @include('teachers._form', ['employee' => null])
</details>
@push('js')<script>
document.querySelector('[data-open-staff]')?.addEventListener('click',()=>{document.getElementById('add-staff').open=true});
if(location.hash === '#add-staff') document.getElementById('add-staff').open=true;
</script>@endpush
@endsection
