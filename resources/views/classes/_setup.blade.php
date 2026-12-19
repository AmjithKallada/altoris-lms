<div class="card">
  <h3>Class capacity</h3>
  <p class="mut">{{ $students->count() }} active students are enrolled. Admissions above capacity require an explicit admin approval.</p>
  <form method="post" action="/classes/{{ $classroom->id }}/capacity">@csrf
    <div class="row"><label class="f">Maximum students<input name="capacity" type="number" min="{{ max(1, $students->count()) }}" step="1" value="{{ $classroom->capacity }}" required></label></div>
    <button>Save capacity</button>
  </form>
</div>
<div class="card">
  <h3>Class teacher</h3><p class="mut">The class teacher can manage class records and prepare weekly timetables.</p>
  <form method="post" action="/classes/{{ $classroom->id }}/teacher">@csrf
    <div class="row"><label class="f">Class teacher<select name="teacher_id"><option value="">Unassigned</option>
    @foreach($teachers as $teacher)<option value="{{ $teacher->id }}" @selected($classroom->teacher_id == $teacher->id)>{{ $teacher->name }}</option>@endforeach</select></label></div>
    <button>Save class teacher</button>
  </form>
</div>
<div class="card">
  <h3>Subject teachers</h3><p class="mut">Assign a teacher to each subject in this class. A teacher can teach multiple subjects and classes.</p>
  @forelse($assignments as $assignment)
    <div class="academic-item academic-line"><div><strong>{{ $assignment->course->name }}</strong><small>{{ $assignment->teacher->name }}</small></div>
      <form method="post" action="/classes/{{ $classroom->id }}/assignments/{{ $assignment->id }}/remove">@csrf<button class="danger sm">Remove</button></form></div>
  @empty<p class="mut">No subject teachers assigned.</p>@endforelse
  <form class="academic-form" method="post" action="/classes/{{ $classroom->id }}/assignments">@csrf
    <div class="row"><label class="f">Subject<select name="course_id" required><option value="">Choose subject</option>@foreach($courses as $course)<option value="{{ $course->id }}">{{ $course->name }}</option>@endforeach</select></label>
    <label class="f">Teacher<select name="teacher_id" required><option value="">Choose teacher</option>@foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach</select></label></div>
    <div class="row"><button>Assign teacher</button><a class="btn alt" href="/courses">Manage subjects</a><a class="btn alt" href="/teachers">Manage staff</a></div>
  </form>
</div>
