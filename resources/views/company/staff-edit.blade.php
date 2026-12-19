@extends('company.layout')
@section('title', 'Edit employee')
@section('content')
<div class="co-heading"><div><div class="kicker">ADMINISTRATION</div><h1>Edit employee</h1><p>{{ $employee->name }}</p></div></div>
<div class="panel">@include('company._staff-form')</div>
@endsection
