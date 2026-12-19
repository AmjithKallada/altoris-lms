@php
  $department = old('department', $employee?->company_department ?? 'sales');
  $chosen = old('permissions', old('permissions_present') ? [] : ($employee?->company_permissions ?? $presets['sales']));
@endphp
<form class="edit-form staff-form" method="post" action="{{ $employee ? '/company/staff/'.$employee->id : '/company/staff' }}">@csrf
  <input type="hidden" name="permissions_present" value="1">
  <div class="form-grid">
    <label>Name<input name="name" value="{{ old('name', $employee?->name) }}" maxlength="120" required></label>
    <label>Email<input type="email" name="email" value="{{ old('email', $employee?->email) }}" required></label>
    <label>Department<select name="department" class="department">@foreach(array_keys($presets) as $d)<option value="{{ $d }}" @selected($department === $d)>{{ ucfirst($d) }}</option>@endforeach</select></label>
    <label>Account status<select name="enabled"><option value="1" @selected((string) old('enabled', $employee?->company_enabled ?? true) === '1')>Enabled</option><option value="0" @selected((string) old('enabled', $employee?->company_enabled ?? true) === '0')>Disabled</option></select></label>
    <label>{{ $employee ? 'New password (optional)' : 'Password' }}<input type="password" name="password" minlength="12" autocomplete="new-password" @required(!$employee)></label>
    <label>Confirm password<input type="password" name="password_confirmation" minlength="12" autocomplete="new-password" @required(!$employee)></label>
  </div>
  <fieldset><legend>Workspace permissions</legend>
    <p class="muted">Department presets can be adjusted individually. Passwords require at least 12 characters.</p>
    <div class="permission-grid">
    @foreach(['institutions' => 'Institutions', 'payments' => 'Finance', 'support' => 'Support', 'leads' => 'Sales leads'] as $prefix => $title)
      <div class="permission-section"><b>{{ $title }}</b>
        @foreach($labels as $key => $label)
          @if(str_starts_with($key, $prefix.'.'))
          <label class="check"><input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $chosen, true))> {{ $label }}</label>
          @endif
        @endforeach
      </div>
    @endforeach
    </div>
  </fieldset>
  <div class="actions"><button class="primary">{{ $employee ? 'Save employee' : 'Create login' }}</button><a class="secondary" href="/company/staff">Back to employees</a></div>
</form>
@push('scripts')<script>
document.querySelectorAll('.staff-form').forEach(form=>{
  const presets=@json($presets), department=form.querySelector('.department');
  const checks=form.querySelectorAll('[name="permissions[]"]');
  const byKey=Object.fromEntries([...checks].map(c=>[c.value,c]));
  const dependencies={'institutions.create':['institutions.view'],'payments.record':['payments.view','institutions.view'],'support.manage':['support.view','institutions.view'],'leads.manage':['leads.view']};
  department.addEventListener('change',()=>{
    if(department.value==='custom') return;
    checks.forEach(c=>c.checked=(presets[department.value]||[]).includes(c.value));
  });
  checks.forEach(c=>c.addEventListener('change',()=>{
    department.value='custom';
    if(c.checked) (dependencies[c.value]||[]).forEach(key=>byKey[key].checked=true);
    else Object.entries(dependencies).forEach(([key,needs])=>{if(needs.includes(c.value)) byKey[key].checked=false});
  }));
});
</script>@endpush
