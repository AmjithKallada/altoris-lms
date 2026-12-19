@extends('layouts.app')
@push('styles')<link rel="stylesheet" href="/css/staff-directory.css?v=1">@endpush
@section('content')
<div class="staff-heading"><div><div class="staff-kicker">Staff directory</div><h2>Edit staff account</h2><p class="sub">{{ $employee->name }}</p></div>
  <a class="btn alt" href="/teachers">Back to directory</a></div>
<section class="card"><h3>Account details</h3>
  @include('teachers._form', ['employee' => $employee])
</section>
@if($employee->id !== auth()->id())
<section class="card staff-remove"><h3>Remove account</h3>
  <p class="mut">Reassign any classes first. Accounts with subject assignment history must be retained.</p>
  <form method="post" action="/teachers/{{ $employee->id }}" onsubmit="return confirmForm(event, 'Remove this staff account?')">@csrf @method('DELETE')
    <button class="danger" type="submit">Remove account</button>
  </form>
</section>
@endif
@endsection
