<form class="staff-form" method="post" action="{{ $employee ? '/teachers/'.$employee->id : '/teachers' }}">@csrf
  <input type="hidden" name="form_context" value="{{ $employee ? 'edit' : 'create' }}">
  <div class="staff-form-grid">
    <label class="f">Full name<input name="name" value="{{ old('name', $employee?->name) }}" maxlength="120" required></label>
    <label class="f">Email address<input name="email" type="email" value="{{ old('email', $employee?->email) }}" required></label>
    <label class="f">Role
      @if($employee && $employee->id === auth()->id())
        <input value="{{ $roles[$employee->role]['label'] }}" disabled><input type="hidden" name="role" value="{{ $employee->role }}">
      @else
        <select name="role" required>@foreach($roles as $key => $definition)
          <option value="{{ $key }}" @selected(old('role', $employee?->role ?? 'teacher') === $key)>{{ $definition['label'] }}</option>
        @endforeach</select>
      @endif
    </label>
    <label class="f">{{ $employee ? 'New password (optional)' : 'Password' }}
      <input name="password" type="password" minlength="8" autocomplete="new-password" @required(!$employee)>
    </label>
    <label class="f">Confirm password
      <input name="password_confirmation" type="password" minlength="8" autocomplete="new-password" @required(!$employee)>
    </label>
  </div>
  <div class="staff-form-actions"><button type="submit">{{ $employee ? 'Save changes' : 'Create account' }}</button>
    @if($employee)<a class="btn alt" href="/teachers">Back to directory</a>@endif
  </div>
</form>
