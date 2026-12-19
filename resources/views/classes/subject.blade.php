@extends('layouts.app')
@section('content')
<div class="row" style="margin:0 0 12px"><a class="btn alt sm" href="/classes">← My classes</a></div>
<div class="banner" style="--h:{{ crc32($classroom->name) % 360 }}"><div>
  <small>My class workspace</small><h1>{{ $classroom->name }}</h1>
  <div class="chips"><span class="chip w">{{ $students->count() }} students</span><span class="chip w">Subject teacher · read-only</span></div>
</div></div>
<div class="tabbar"><div class="tabs" id="subjectTabs">
  @foreach(['overview' => 'Overview', 'people' => 'People', 'attendance' => 'Attendance', 'gradebook' => 'Gradebook', 'notes' => 'Notes', 'timetable' => 'Timetable', 'calendar' => 'Calendar', 'feedback' => 'Feedback'] as $key => $label)
  <a href="#{{ $key }}" data-subject-tab="{{ $key }}">{{ $label }}</a>
  @endforeach
</div></div>
<section data-subject-panel="overview">
  <div class="card"><h3>Class dashboard</h3>
    <p class="mut">Your subjects · @foreach($ownAssignments as $assignment){{ $assignment->course->name }}{{ !$loop->last ? ', ' : '' }}@endforeach</p>
    <div class="row"><span class="chip">{{ $students->count() }} students</span>
      <span class="chip">{{ $todayPct === null ? 'Attendance pending today' : $todayPct.'% present today' }}</span>
      <a class="btn alt" href="#timetable">Weekly timetable</a><a class="btn alt" href="#feedback">Class feedback</a></div>
    <a class="btn alt" href="/classes/{{ $classroom->id }}/assistant">Automation Studio</a>
  </div>
  <div class="card"><h3>Upcoming homework</h3>@forelse($upcoming as $n)<p>{{ $n->title }} · {{ $n->due_date->format('d M') }}</p>@empty<p class="mut">Nothing due.</p>@endforelse</div>
</section>
<section data-subject-panel="people"><div class="card"><h3>Class students</h3><div class="people">
  @forelse($students as $s)<div class="pc"><b>{{ $s->name }}</b><small>Roll {{ $s->roll_no ?: '–' }}</small></div>@empty<p class="mut">No students yet.</p>@endforelse
</div></div></section>
<section data-subject-panel="attendance"><div class="card"><h3>Attendance · {{ $date }}</h3>
  <form method="get" class="row"><label class="f">Date<input type="date" name="date" value="{{ $date }}"></label><button>View</button></form>
  @forelse($students as $s)<div class="lb"><b>{{ $s->name }}</b><span class="chip">{{ ucfirst($att[$s->id] ?? 'Not marked') }}</span></div>@empty<p class="mut">No students yet.</p>@endforelse
</div></section>
<section data-subject-panel="gradebook"><div class="card"><h3>Gradebook</h3>
  @foreach($assessments as $assessment)
    <details><summary>{{ $assessment->title }} · {{ $assessment->max_marks }} marks</summary>
      @foreach($students as $s)<div class="lb"><span>{{ $s->name }}</span><b>{{ $allScores[$assessment->id][$s->id]->marks ?? '–' }}</b></div>@endforeach
    </details>
  @endforeach
  @if($assessments->isEmpty())<p class="mut">No assessments yet.</p>@endif
</div></section>
<section data-subject-panel="notes"><div class="card"><h3>Class notes</h3>
  @forelse($notes as $note)<article><h4>{{ $note->title }}</h4><p>{{ $note->body }}</p></article>@empty<p class="mut">No notes yet.</p>@endforelse
  @if($notes->nextPageUrl())<a class="btn alt" href="{{ $notes->nextPageUrl() }}#notes">More notes</a>@endif
</div></section>
<section data-subject-panel="timetable" id="timetable">@include('classes._timetable')</section>
<section data-subject-panel="calendar" id="calendar">@include('partials.calendar', ['endpoint' => '/classes/'.$classroom->id.'/calendar/events'])</section>
<section data-subject-panel="feedback" id="feedback">@include('feedback._class', ['types' => $feedbackTypes])</section>
<script>
(() => {
  const panels=[...document.querySelectorAll('[data-subject-panel]')], tabs=[...document.querySelectorAll('[data-subject-tab]')];
  function show() {
    const key=panels.some(p=>p.dataset.subjectPanel===location.hash.slice(1))?location.hash.slice(1):'overview';
    panels.forEach(p=>p.hidden=p.dataset.subjectPanel!==key);
    tabs.forEach(t=>t.classList.toggle('on',t.dataset.subjectTab===key));
  }
  window.addEventListener('hashchange',show); show();
})();
</script>
@endsection
