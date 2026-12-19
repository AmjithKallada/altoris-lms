@extends('company.layout')
@section('title', 'Add institution')
@section('content')
<div class="co-heading"><div><div class="kicker">SALES</div><h1>Add institution</h1><p>Create an institution and its administrator login.</p></div></div>
<form class="panel edit-form" method="post" action="/company/institutions">@csrf
  <div class="form-grid">
    <label>Institution type<select name="type">@foreach(['school','college','tuition'] as $type)<option value="{{ $type }}" @selected(old('type') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></label>
    <label>Institution name<input name="school" value="{{ old('school') }}" required maxlength="120"></label>
    <label>Admin name<input name="name" value="{{ old('name') }}" required></label>
    <label>Admin email<input type="email" name="email" value="{{ old('email') }}" required></label>
    <label>Admin password<input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
    <label>Package<select name="package_id"><option value="">No package</option>@foreach($packages as $p)<option value="{{ $p->id }}" @selected(old('package_id') == $p->id)>{{ $p->name }}</option>@endforeach</select></label>
    <label>Expires on (optional)<input type="date" name="expires_on" value="{{ old('expires_on') }}"></label>
  </div>
  <div class="actions"><button class="primary">Create institution</button><a class="secondary" href="/company/institutions">Cancel</a></div>
</form>
@endsection
