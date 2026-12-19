@extends('company.layout')
@section('title', 'Employees')
@push('styles')<link rel="stylesheet" href="/css/staff-directory.css?v=1">@endpush
@section('content')
<div class="staff-heading"><div><div class="staff-kicker">Company administration</div><h1>Employees &amp; access</h1>
  <p class="muted">Manage company logins, departments and workspace permissions.</p></div>
  <a class="primary" href="#create-employee" data-open-employee>Create employee</a>
</div>
<div class="staff-role-grid">
  @foreach(['all' => 'All employees', 'enabled' => 'Enabled accounts', 'disabled' => 'Disabled accounts'] as $key => $label)
    <div class="staff-role-card"><span class="staff-role-label">{{ $label }}</span><strong>{{ $totals[$key] }}</strong></div>
  @endforeach
</div>
<section class="panel">
  <div class="staff-heading"><div><div class="staff-kicker">Directory</div><h2>Employee accounts</h2></div></div>
  <form class="staff-filters" action="/company/staff" method="get">
    <label>Search<input name="q" value="{{ $q }}" placeholder="Name or email" maxlength="120"></label>
    <label>Department<select name="department"><option value="">All departments</option>
      @foreach(array_keys($presets) as $d)<option value="{{ $d }}" @selected($department === $d)>{{ ucfirst($d) }}</option>@endforeach
    </select></label>
    <label>Status<select name="status"><option value="">All statuses</option>
      @foreach(['enabled', 'disabled'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>@endforeach
    </select></label>
    <button class="primary">Filter</button><a class="secondary" href="/company/staff">Clear</a>
  </form>
  <div class="staff-table-wrap"><table><thead><tr><th>Employee</th><th>Department</th><th>Permissions</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($staff as $u)
    <tr><td data-label="Employee"><b>{{ $u->name }}</b><small>{{ $u->email }}</small></td><td data-label="Department">{{ ucfirst($u->company_department ?? 'custom') }}</td>
      <td data-label="Permissions">{{ count($u->company_permissions ?? []) }} granted</td>
      <td data-label="Status"><span class="staff-badge">{{ $u->company_enabled ? 'Enabled' : 'Disabled' }}</span></td>
      <td data-label="Actions"><a class="secondary" href="/company/staff/{{ $u->id }}/edit">Edit</a></td></tr>
    @empty<tr><td colspan="5">No matching employees. <a href="/company/staff">Clear filters</a></td></tr>@endforelse
  </tbody></table></div>
  <div class="staff-pagination"><span>Showing {{ $staff->firstItem() ?? 0 }}–{{ $staff->lastItem() ?? 0 }} of {{ $staff->total() }}</span>
    @include('company._pages', ['items' => $staff])</div>
</section>
<details class="panel staff-create" id="create-employee" @if($errors->any()) open @endif><summary>Create employee login</summary>
  @include('company._staff-form', ['employee' => null])
</details>
@endsection
@push('scripts')<script>
document.querySelector('[data-open-employee]')?.addEventListener('click',()=>{document.getElementById('create-employee').open=true});
if(location.hash === '#create-employee') document.getElementById('create-employee').open=true;
</script>@endpush
