@extends('layouts.app')
@section('content')
<div class="row"><div><h2>Courses &amp; subjects</h2><p class="sub">Create subjects for class teacher assignments and weekly timetables.</p></div></div>
@if(session('ok'))<div class="form-success">{{ session('ok') }}</div>@endif
<form class="card" method="post" action="/courses">@csrf
  <h3>Add course</h3>
  <div class="row"><label class="f">Course name<input name="name" required maxlength="120" placeholder="e.g. Mathematics"></label>
  <label class="f">Code (optional)<input name="code" maxlength="30"></label></div>
  <input type="hidden" name="active" value="1"><button>Add course</button>
</form>
<div class="card"><h3>Course catalogue</h3>
@forelse($courses as $course)
  <details class="academic-item"><summary><strong>{{ $course->name }}</strong> <span class="chip">{{ $course->active ? 'Active' : 'Archived' }}</span></summary>
    <form class="academic-form" method="post" action="/courses/{{ $course->id }}">@csrf
      <div class="row"><label class="f">Course name<input name="name" value="{{ $course->name }}" required maxlength="120"></label>
      <label class="f">Code<input name="code" value="{{ $course->code }}" maxlength="30"></label>
      <label class="f">Status<select name="active"><option value="1" @selected($course->active)>Active</option><option value="0" @selected(!$course->active)>Archived</option></select></label></div>
      <button>Save course</button>
    </form>
  </details>
@empty<p class="mut">No courses yet.</p>@endforelse
{{ $courses->links() }}
</div>
@endsection
