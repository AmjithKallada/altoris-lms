@extends('layouts.app')
@section('content')
@php($sc = \App\Models\School::current())
@php($capacity = max(1, (int) ($classroom->capacity ?? 60)))
@if(auth()->user()->role === 'teacher')
<div class="row" style="margin:0 0 12px"><a class="btn alt sm" href="/classes">← My classes</a></div>
@endif
<div class="banner" style="--h:{{ crc32($classroom->name) % 360 }}">
<div><small>@t('class')</small><h1>{{ $classroom->name }}</h1>
<div class="chips"><span class="chip w"><svg class="i"><use href="#i-users"/></svg> {{ $students->count() }} / {{ $capacity }} students</span>
<span class="chip w">{{ $todayPct === null ? 'Attendance not marked today' : '✓ '.$todayPct.'% present today' }}</span></div></div>
<div class="send">Notify @tl('guardians') via<br>@include('partials.channels')</div></div>

<div class="tabbar"><div class="tabs"><a href="#stream" data-t="stream">Overview</a><a href="#notes" data-t="notes">Notes</a><a href="#people" data-t="people">People</a><a href="#attendance" data-t="attendance">Attendance</a><a href="#gradebook" data-t="gradebook">Gradebook</a><a href="#timetable" data-t="timetable">Timetable</a><a href="#calendar" data-t="calendar">Calendar</a><a href="#feedback" data-t="feedback">Feedback</a>@if(auth()->user()->isAdmin())<a href="#setup" data-t="setup">Class setup</a>@endif</div>
<div class="termbar"><span class="mut">@t('term')</span><select id="termSel"><option value="all">All</option>@foreach($terms as $t)<option value="{{ $t->id }}" @selected($term && $term->id == $t->id)>{{ $t->name }}</option>@endforeach</select>
<button class="alt sm" id="tNew">+ New</button>@if($term)<button class="danger sm" id="tDel" data-id="{{ $term->id }}" title="Delete this term" style="color:var(--bad)">Delete</button>@endif</div></div>

{{-- STREAM --}}
<div class="tab" id="stream"><div class="stream"><div>
<div class="card"><h3>Class dashboard</h3><div class="row">
  <a class="btn alt class-shortcut" href="#people" data-t="people">{{ $students->count() }} students</a>
  <a class="btn alt class-shortcut" href="#attendance" data-t="attendance">{{ $todayPct === null ? 'Attendance pending' : $todayPct.'% present today' }}</a>
  <a class="btn alt class-shortcut" href="#timetable" data-t="timetable">Weekly timetable</a>
  <a class="btn alt class-shortcut" href="#feedback" data-t="feedback">Class feedback</a>
  <a class="btn alt" href="/classes/{{ $classroom->id }}/assistant">Automation Studio</a>
</div></div>
<div class="card composer"><div class="cp" id="goNotes">@include('partials.avatar', ['n' => auth()->user()->name, 'ini' => 1])<span>Announce something or assign homework…</span><a href="#notes" class="goN" style="margin-left:auto">All notes →</a></div></div>


@forelse($feed as $it)
@if($it instanceof \App\Models\Note)
<div class="card post"><span class="pi {{ $it->type === 'homework' ? 'hw' : 'nt' }}"><svg class="i"><use href="#i-{{ $it->type === 'homework' ? 'note' : 'cal' }}"/></svg></span>
<div style="flex:1"><h4>{{ $it->title }}</h4><div class="m">{{ $it->type === 'homework' ? 'Homework' : 'Announcement' }} · {{ $it->created_at->diffForHumans() }} · {{ $it->student->name ?? 'Whole class' }}</div>
@if($it->body)<p>{{ $it->body }}</p>@endif
@if($it->due_date)<span class="chip warn">Due {{ $it->due_date->format('d M') }}</span> @endif
<button class="alt sm sendN" data-id="{{ $it->id }}"><svg class="i"><use href="#i-share"/></svg> Send to @tl('guardians')</button></div></div>
@else
<div class="card post"><span class="pi st"><svg class="i"><use href="#i-star"/></svg></span><div><h4>{{ $it->student->name }} earned +{{ $it->points }} ⭐</h4><div class="m">{{ $it->reason }} · {{ $it->created_at->diffForHumans() }}</div></div></div>
@endif
@empty<div class="card mut" style="text-align:center">Nothing here yet. Post homework or give a student a ⭐ — it shows up here.</div>@endforelse
</div><div>
<div class="card"><h3>Upcoming homework</h3>@forelse($upcoming as $n)<div class="lb"><span class="chip warn">{{ $n->due_date->format('d M') }}</span><span>{{ $n->title }}</span></div>@empty<p class="mut" style="margin:0">Nothing due 🎉</p>@endforelse</div>
<div class="card"><h3>⭐ Class stars (this month)</h3>@forelse($board as $s)<div class="lb"><span class="rk">{{ $loop->iteration }}</span>@include('partials.avatar', ['n' => $s->name])<b>{{ $s->name }}</b><span class="pts">{{ $stars[$s->id] }}</span></div>@empty<p class="mut" style="margin:0">Go to People, select students and give stars.</p>@endforelse</div>
</div></div></div>

{{-- NOTES --}}
<div class="tab" id="notes">
<div class="card"><form method="get" class="row" style="margin:0"><input type="hidden" name="tab" value="notes"><input type="hidden" name="term" value="{{ $term->id ?? 'all' }}">
<input name="q" value="{{ request('q') }}" placeholder="Search notes…" style="flex:1;min-width:170px">
<select name="type"><option value="">All types</option><option value="homework" @selected(request('type') === 'homework')>Homework</option><option value="note" @selected(request('type') === 'note')>Notes</option></select>
<select name="who"><option value="">Everyone</option><option value="class" @selected(request('who') === 'class')>Whole @tl('class') only</option>@foreach($students as $s)<option value="{{ $s->id }}" @selected((string) request('who') === (string) $s->id)>{{ $s->name }}</option>@endforeach</select>
<select name="sort"><option value="">Newest first</option><option value="due" @selected(request('sort') === 'due')>By due date</option></select>
<button class="alt">Filter</button>@if(request()->hasAny(['q', 'type', 'who', 'sort']))<a class="btn alt sm" href="?term={{ $term->id ?? 'all' }}#notes">Clear</a>@endif
<button type="button" id="nNew" style="margin-left:auto">+ New note</button></form></div>

<div class="card" id="cForm" hidden><h3>New note</h3>
<div class="row"><select id="n_type"><option value="homework">📚 Homework</option><option value="note">📝 Note / announcement</option></select>
<div class="note-student-picker" id="nStudentPicker">
<button type="button" class="alt note-student-toggle" id="nStudentToggle" data-whole-label="Whole @tl('class')" aria-expanded="false" aria-controls="nStudentMenu">Whole @tl('class')</button>
<div class="note-student-menu" id="nStudentMenu" hidden>
<input id="nStudentSearch" type="search" aria-label="Search students" placeholder="Search students…" autocomplete="off">
<div class="note-student-options" role="group" aria-label="Select students">
<label class="note-student-option"><input type="checkbox" id="nWholeClass" checked><span>Whole @tl('class')</span></label>
@foreach($students as $s)<label class="note-student-option" data-student-option><input type="checkbox" class="n-student-option" value="{{ $s->id }}"><span>{{ $s->name }}</span></label>@endforeach
</div>
<p id="nStudentNoResults" class="mut" hidden>No matching students.</p>
</div>
</div>
<input id="n_due" type="date" title="Due date">@if($term)<span class="chip">{{ $term->name }}</span>@endif</div>
<input id="n_title" placeholder="Title" style="width:100%;margin-bottom:8px"><textarea id="n_body" rows="3" style="width:100%" placeholder="Details…"></textarea>
<div class="row"><label><input type="checkbox" id="n_send"> Also send to @tl('guardians') now</label><span style="margin-left:auto"></span><button class="alt" id="cCancel">Cancel</button><button id="addN">Save note</button></div></div>

<p class="mut" style="margin:0 4px 12px">{{ $notes->total() }} note(s){{ $term ? ' · '.$term->name : '' }}</p>
@forelse($notes as $n)
<div class="card post"><span class="pi {{ $n->type === 'homework' ? 'hw' : 'nt' }}"><svg class="i"><use href="#i-{{ $n->type === 'homework' ? 'note' : 'cal' }}"/></svg></span>
<div style="flex:1;min-width:0"><div class="row" style="margin:0"><h4 style="margin:0;margin-right:auto">{{ $n->title }}</h4>@if($n->due_date)<span class="chip warn">Due {{ $n->due_date->format('d M') }}</span>@endif</div>
<div class="m">{{ $n->type === 'homework' ? 'Homework' : 'Note' }} · {{ $n->created_at->format('d M Y') }} · {{ $n->student->name ?? 'Whole class' }}@if(!$term && $n->term) · {{ $n->term->name }}@endif</div>
@if($n->body)<p style="margin:6px 0">{{ \Illuminate\Support\Str::limit($n->body, 220) }}</p>@endif
<div class="row" style="margin-bottom:0"><button class="alt sm sendN" data-id="{{ $n->id }}"><svg class="i"><use href="#i-share"/></svg> Send to @tl('guardians')</button><button class="danger sm delN" data-id="{{ $n->id }}" style="color:var(--bad)">Delete</button></div></div></div>
@empty<div class="card mut" style="text-align:center">No notes found{{ request()->hasAny(['q', 'type', 'who']) ? ' for these filters' : ' yet — click “New note”' }}.</div>@endforelse
@if($notes->hasPages())<div class="row" style="justify-content:center">@if($notes->previousPageUrl())<a class="btn alt sm" href="{{ $notes->previousPageUrl() }}#notes">← Newer</a>@endif<span class="mut">Page {{ $notes->currentPage() }} of {{ $notes->lastPage() }}</span>@if($notes->nextPageUrl())<a class="btn alt sm" href="{{ $notes->nextPageUrl() }}#notes">Older →</a>@endif</div>@endif
</div>

{{-- PEOPLE --}}
<div class="tab" id="people">
<div class="card row"><label><input type="checkbox" id="allP"> Select all</label><span class="mut" id="selN"></span><span style="margin-left:auto"></span>
<button class="gold" id="kBtn"><svg class="i"><use href="#i-star"/></svg> Give stars</button><button class="alt" id="shBtn"><svg class="i"><use href="#i-share"/></svg> Share @tl('portal')</button>
<button class="alt" id="sAdd"><svg class="i"><use href="#i-plus"/></svg> Add student</button><button class="red sm" id="rmS">Remove</button></div>
<div class="people">@forelse($students as $s)<div class="pc" role="button" tabindex="0" aria-pressed="false" data-id="{{ $s->id }}">@include('partials.avatar', ['n' => $s->name, 'big' => 1])<b>{{ $s->name }}</b><small>Roll {{ $s->roll_no ?: '–' }}</small>
<div class="meta"><span class="chip">⭐ {{ $stars[$s->id] ?? 0 }}</span>@if(($streak[$s->id] ?? 0) >= 3)<span class="chip fire">🔥 {{ $streak[$s->id] }}</span>@endif
@if(isset($avg[$s->id]))<span class="chip ok">{{ $avg[$s->id] }}%</span>@endif</div></div>
@empty<div class="card mut">No students yet — click “Add student”.</div>@endforelse</div></div>

{{-- ATTENDANCE --}}
<div class="tab" id="attendance">@if($students->isEmpty())<div class="card" style="text-align:center"><h3>No students yet</h3><p class="mut">Add students in the People tab first, then come back here.</p><button class="goAdd"><svg class="i"><use href="#i-plus"/></svg> Add students</button></div>@else<div class="card">
<div class="row">Date <input type="date" id="adate" value="{{ $date }}"><button type="button" class="alt" id="markAllPresent">✓ Mark all present</button></div>
<div class="row attendance-bulk">
  <label for="bulkAttendanceStatus">Mark selected students as</label>
  <select id="bulkAttendanceStatus"><option value="">Choose status</option><option value="present">Present</option><option value="absent">Absent</option></select>
  <button type="button" class="alt" id="applyAttendanceBulk">Apply to selected</button>
  <span id="attendanceSelectionCount" class="mut" role="status" aria-live="polite">0 selected</span>
</div>
<div class="sumbar"><span class="pill g">Present <b id="cP">0</b></span><span class="pill r">Absent <b id="cA">0</b></span><span class="pill y">Late <b id="cL">0</b></span><span class="pill b">Leave <b id="cV">0</b></span><div class="bar"><i id="barP" style="width:0"></i></div></div>
<div class="tw"><table><tr><th><input type="checkbox" id="allA" aria-label="Select all students"></th><th>Student</th><th>Status</th><th title="On-time days in a row. Up to {{ $grace }} late/absent slip(s) per month are forgiven.">Streak ⓘ</th></tr>
@foreach($students as $s)<tr><td class="attendance-select-cell" data-student-id="{{ $s->id }}"><input type="checkbox" class="pick" value="{{ $s->id }}" aria-label="Select {{ $s->name }}"></td><td class="attendance-select-cell" data-student-id="{{ $s->id }}"><div class="who">@include('partials.avatar', ['n' => $s->name])<span>{{ $s->name }}</span></div></td><td class="attendance-status" data-student-id="{{ $s->id }}">
@foreach(['present','absent','late','leave'] as $st)<label class="seg s-{{ $st }}"><input type="radio" class="att" name="a{{ $s->id }}" data-id="{{ $s->id }}" value="{{ $st }}" @checked(($att[$s->id] ?? null) === $st)> {{ ucfirst($st) }}</label>@endforeach</td>
<td class="attendance-select-cell" data-student-id="{{ $s->id }}">@if(($streak[$s->id] ?? 0) >= 3)<span class="chip fire">🔥 {{ $streak[$s->id] }} on-time days</span>@endif</td></tr>@endforeach</table></div>
<div class="row"><button id="saveA">Save attendance</button><button class="alt" id="sendA">Send to @tl('guardians') (selected / all)</button><button class="alt" id="sendAbs">Absentees only</button></div>
<p id="attendanceStatus" class="mut" role="status" aria-live="polite">Attendance is up to date.</p></div>@endif</div>

{{-- GRADEBOOK --}}
<div class="tab" id="gradebook">@if($students->isEmpty())<div class="card" style="text-align:center"><h3>No students yet</h3><p class="mut">Add students to enter marks, or create a test in advance.</p><button class="goAdd"><svg class="i"><use href="#i-plus"/></svg> Add students</button> <button class="alt" id="aBtn">New test / viva</button></div>@else<div class="card">
<div class="row">@foreach($assessments as $x)<a href="?a={{ $x->id }}&term={{ $term->id ?? 'all' }}#gradebook" class="chip {{ $a && $a->id == $x->id ? '' : 'w' }}" style="{{ $a && $a->id == $x->id ? '' : 'background:var(--th);color:var(--mut)' }}">{{ $x->type === 'viva' ? '🎤' : '📝' }} {{ $x->title }}</a>@endforeach
<button class="alt sm" id="aBtn"><svg class="i"><use href="#i-plus"/></svg> New test / viva</button></div>
@if($a)<div class="tw"><table><tr><th>Student</th><th>Marks / {{ $a->max_marks }}</th><th>Score</th><th>{{ $term ? 'Term avg' : 'Overall avg' }}</th></tr>
@foreach($students as $s)@php($m = $scores[$s->id] ?? null)<tr><td><div class="who">@include('partials.avatar', ['n' => $s->name])<span>{{ $s->name }}</span></div></td>
<td><input class="mk" min="0" data-id="{{ $s->id }}" data-max="{{ $a->max_marks }}" type="number" step="0.5" max="{{ $a->max_marks }}" value="{{ $m }}" style="width:100px"></td>
<td><span class="chip pct">{{ $m !== null ? round($m * 100 / $a->max_marks).'%'.($gradeOn ? ' · '.\App\Support\Lbl::letter(round($m * 100 / $a->max_marks)) : '') : '–' }}</span></td><td>@isset($avg[$s->id])<div class="pbar"><i style="width:{{ $avg[$s->id] }}%"></i></div><small class="mut">{{ $avg[$s->id] }}%</small>@endisset</td></tr>@endforeach</table>
</div><div class="row"><button id="saveM">Save marks</button><button class="alt" id="sendM">Send results to @tl('guardians')</button></div>
@else<p class="mut">Create a test or viva to start entering marks.</p>@endif</div>@endif</div>

<div class="tab" id="timetable">@include('classes._timetable')</div>
<div class="tab" id="calendar">@include('partials.calendar', ['endpoint' => '/classes/'.$classroom->id.'/calendar/events', 'closureDialogOutside' => true])</div>
<div class="tab" id="feedback">@include('feedback._class', ['classroom' => $classroom, 'types' => $feedbackTypes])</div>
@if(auth()->user()->isAdmin())
<div class="tab" id="setup">@include('classes._setup')</div>
@endif
@include('partials.calendar-closure-dialog')
{{-- dialogs --}}
<dialog id="sDlg"><h3>Add student</h3>
<p class="mut" id="capacityMessage" hidden></p>
@if(auth()->user()->isAdmin())<label id="capacityApproval" class="capacity-approval" hidden><input type="checkbox" id="s_capacity_override"> I approve adding a student above this class's capacity.</label>@endif
<label class="f">Name<input id="s_name" aria-describedby="s_name_error"><span class="field-error" id="s_name_error" role="alert" hidden></span></label>
<label class="f">Roll no.<input id="s_roll" aria-describedby="s_roll_error"><span class="field-error" id="s_roll_error" role="alert" hidden></span></label>
<label class="f">@t('guardian') name<input id="s_pn" aria-describedby="s_pn_error"><span class="field-error" id="s_pn_error" role="alert" hidden></span></label>
<label class="f">@t('guardian') phone (+91…)<input id="s_ph" aria-describedby="s_ph_error"><span class="field-error" id="s_ph_error" role="alert" hidden></span></label>
<label class="f">@t('guardian') email<input id="s_em" aria-describedby="s_em_error"><span class="field-error" id="s_em_error" role="alert" hidden></span></label>
<label class="f">Student phone (optional)<input id="s_sph" aria-describedby="s_sph_error"><span class="field-error" id="s_sph_error" role="alert" hidden></span></label>
<label class="f">Student email (optional)<input id="s_sem" aria-describedby="s_sem_error"><span class="field-error" id="s_sem_error" role="alert" hidden></span></label>
@php($feeAmt = $classroom->fee_amount ?: $sc->fee_amount)@if($feeAmt > 0)<label><input type="checkbox" id="s_fee" @checked($sc->auto_bill_students)> Add {{ $term ? $term->name : 'default' }} fee ₹{{ number_format($feeAmt) }}</label>@else<p class="mut">Set a standard fee in Settings to auto-bill new students.</p><input type="hidden" id="s_fee">@endif
<div class="row"><button id="addS">Add</button><button class="alt" onclick="this.closest('dialog').close()">Cancel</button></div></dialog>

<dialog id="kDlg"><h3>⭐ Give stars</h3><p class="mut" id="kWho"></p>
<div class="row">@foreach(['Helpful', 'Great homework', 'Participation', 'Kindness', 'Improvement', 'Viva star'] as $r)<button class="rs" type="button">{{ $r }}</button>@endforeach</div>
<label class="f">Reason<input id="k_reason" placeholder="Why are they getting stars?"></label>
<label class="f">Stars<select id="k_pts"><option>1</option><option selected>2</option><option>3</option><option>4</option><option>5</option></select></label>
<label><input type="checkbox" id="k_send" checked> Tell @tl('guardians') (positive notes keep families engaged)</label>
<div class="row"><button class="gold" id="saveK">Give stars</button><button class="alt" onclick="this.closest('dialog').close()">Cancel</button></div></dialog>

<dialog id="aDlg"><h3>New test / viva</h3><form method="post" action="/classes/{{ $classroom->id }}/assessments">@csrf<input type="hidden" name="term_id" value="{{ $term->id ?? '' }}">
<label class="f">Title<input name="title" required placeholder="Unit Test 1"></label><label class="f">Type<select name="type"><option value="test">Test</option><option value="viva">Viva</option></select></label>
<label class="f">Max marks<input name="max_marks" type="number" step="0.5" required></label><label class="f">Date<input name="date" type="date" value="{{ today()->toDateString() }}" required></label>
<div class="row"><button>Create</button><button type="button" class="alt" onclick="this.closest('dialog').close()">Cancel</button></div></form></dialog>

<dialog id="tDlg"><h3>New @tl('term')</h3><p class="mut">Notes and marks for this @tl('class') are grouped by @tl('term').</p>
<form id="termForm" novalidate>
<label class="f">Name<input id="t_name" name="name" required placeholder="e.g. @t('term_example')"></label>
<div class="row"><label class="f" style="flex:1">Starts<input id="t_s" name="starts_on" type="date"></label><label class="f" style="flex:1">Ends<input id="t_e" name="ends_on" type="date"></label></div>
<label><input type="checkbox" id="t_bill" name="bill" @checked($sc->auto_bill_terms)> Bill all students for this @tl('term')@if($classroom->fee_amount ?: $sc->fee_amount) (₹{{ number_format($classroom->fee_amount ?: $sc->fee_amount) }} each)@endif</label>
<div class="row"><button id="tSave" type="submit">Create @tl('term')</button><button type="button" class="alt" onclick="this.closest('dialog').close()">Cancel</button></div>
</form></dialog>

@push('js')
<script>
const TERM='{{ $term->id ?? '' }}',TQ='{{ $term->id ?? 'all' }}',C='/classes/{{ $classroom->id }}', ch=()=>$('.ch:checked').map((i,e)=>e.value).get(), ids=s=>$(s+':checked').map((i,e)=>e.value).get(), sel=()=>$('.pc.sel').map((i,e)=>$(e).data('id')).get();
function tab(t){$('.tab,.tabs a').removeClass('on');$('#'+t+',[data-t='+t+']').addClass('on');history.replaceState(null,'','#'+t)}
$('.tabs a,.class-shortcut').click(function(e){e.preventDefault();tab($(this).data('t'))});const TABS=['stream','notes','people','attendance','gradebook','timetable','calendar','feedback','setup'],TP=new URLSearchParams(location.search).get('tab');
tab(TABS.includes(location.hash.slice(1))?location.hash.slice(1):(TABS.includes(TP)?TP:'stream'));
// stream
const openN=()=>{$('#cForm').prop('hidden',false);$('#n_title').focus()};
$('#nNew').click(openN);$('#cCancel').click(()=>$('#cForm').prop('hidden',true));
$('#goNotes').click(()=>{tab('notes');openN()});$('.goN').click(e=>{e.preventDefault();e.stopPropagation();tab('notes')});
$('.delN').click(async function(){if(await confirmAction('Delete this note?'))post('/notes/'+$(this).data('id')+'/delete',{},()=>setTimeout(()=>location.reload(),600))});
const noteStudentPicker=document.getElementById('nStudentPicker'),noteStudentMenu=document.getElementById('nStudentMenu'),noteStudentToggle=document.getElementById('nStudentToggle'),noteStudentSearch=document.getElementById('nStudentSearch'),noteStudentChoices=[...document.querySelectorAll('.n-student-option')],wholeClassChoice=document.getElementById('nWholeClass');
function updateNoteStudentSelection(){
 const selected=noteStudentChoices.filter(choice=>choice.checked);
 wholeClassChoice.checked=selected.length===0;
 noteStudentToggle.textContent=selected.length?`${selected.length} student${selected.length===1?'':'s'} selected`:noteStudentToggle.dataset.wholeLabel;
}
$('#nStudentToggle').click(function(){
 noteStudentMenu.hidden=!noteStudentMenu.hidden;
 this.setAttribute('aria-expanded',String(!noteStudentMenu.hidden));
 if(!noteStudentMenu.hidden)noteStudentSearch.focus();
});
$('#nWholeClass').change(function(){
 if(this.checked)noteStudentChoices.forEach(choice=>choice.checked=false);
 updateNoteStudentSelection();
});
$('.n-student-option').change(function(){updateNoteStudentSelection()});
$('#nStudentSearch').on('input',function(){
 const query=this.value.trim().toLocaleLowerCase();
 let visible=0;
 document.querySelectorAll('[data-student-option]').forEach(option=>{
  option.hidden=!option.textContent.toLocaleLowerCase().includes(query);
  if(!option.hidden)visible++;
 });
 document.getElementById('nStudentNoResults').hidden=visible>0;
});
$('#nStudentSearch').on('keydown',function(e){
 if(e.key==='Escape'){noteStudentMenu.hidden=true;noteStudentToggle.setAttribute('aria-expanded','false');noteStudentToggle.focus()}
});
document.addEventListener('click',e=>{
 if(!noteStudentPicker.contains(e.target)){noteStudentMenu.hidden=true;noteStudentToggle.setAttribute('aria-expanded','false')}
});
// terms
function goTerm(id){const current=location.hash||'#stream';location.href=C+'?term='+encodeURIComponent(id)+current}
$('#termSel').change(function(){goTerm(this.value)});$('#tNew').click(()=>$('#tDlg')[0].showModal());
$('#termForm').on('submit',function(e){
 e.preventDefault();
 if(this.querySelector(':invalid'))return;
 post(C+'/terms',{name:$('#t_name').val(),starts_on:$('#t_s').val(),ends_on:$('#t_e').val(),bill:$('#t_bill').is(':checked')?1:0},r=>goTerm(r.id));
});
$('#tDel').click(async function(){if(await confirmAction('Delete this term? Its notes and tests are kept under “All”.'))post('/terms/'+$(this).data('id')+'/delete',{},()=>goTerm('all'))});
$('#addN').click(()=>post(C+'/notes',{term_id:TERM,type:$('#n_type').val(),student_ids:$('.n-student-option:checked').map((i,e)=>e.value).get(),title:$('#n_title').val(),body:$('#n_body').val(),due_date:$('#n_due').val(),send:$('#n_send').is(':checked')?1:0,channels:ch()},()=>setTimeout(()=>location.reload(),900)));
$('.sendN').click(function(){post('/notes/'+$(this).data('id')+'/send',{channels:ch()})});
// people
const upd=()=>$('#selN').text(sel().length?sel().length+' selected':'Tap students to select');upd();
$('.pc').click(function(){$(this).toggleClass('sel').attr('aria-pressed',$(this).hasClass('sel'));upd()})
 .on('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();$(this).click()}});
$('#allP').change(function(){$('.pc').toggleClass('sel',this.checked).attr('aria-pressed',this.checked);upd()});
const studentErrorFields={name:'s_name',roll_no:'s_roll',parent_name:'s_pn',parent_phone:'s_ph',parent_email:'s_em',phone:'s_sph',email:'s_sem'};
function clearStudentField(id){
 const field=document.getElementById(id),message=document.getElementById(id+'_error');
 if(!field||!message)return;
 field.removeAttribute('aria-invalid');message.textContent='';message.hidden=true;
}
function clearStudentErrors(){
 Object.values(studentErrorFields).forEach(clearStudentField);
 const approval=document.getElementById('s_capacity_override');
 if(approval)approval.checked=false;
}
function updateCapacityNotice(){
 const studentCount=@json($students->count());
 const classCapacity=@json($capacity);
 const full=studentCount >= classCapacity;
 const message=document.getElementById('capacityMessage');
 message.hidden=!full;
 if(full)message.textContent=`Class capacity reached (${studentCount} / ${classCapacity}). Ask a school admin to approve an override before admission.`;
 const approval=document.getElementById('capacityApproval');
 if(approval)approval.hidden=!full;
}
function showStudentErrors(errors){
 const unassigned={};
 Object.entries(errors).forEach(([key,messages])=>{
  const id=studentErrorFields[key],field=id&&document.getElementById(id),message=id&&document.getElementById(id+'_error');
  const text=Array.isArray(messages)?messages.join(' '):String(messages);
  if(!field||!message){unassigned[key]=messages;return}
  field.setAttribute('aria-invalid','true');message.textContent=text;message.hidden=false;
 });
 if(Object.keys(unassigned).length){
  if(window.displayValidationErrors)window.displayValidationErrors(unassigned);
  else toast(Object.values(unassigned).flat().join(' '),true,6000);
 }
}
Object.values(studentErrorFields).forEach(id=>document.getElementById(id).addEventListener('input',()=>clearStudentField(id)));
$('#sAdd,.goAdd').click(()=>{clearStudentErrors();updateCapacityNotice();tab('people');$('#sDlg')[0].showModal()});
$('#addS').click(()=>post(C+'/students',{name:$('#s_name').val(),roll_no:$('#s_roll').val(),parent_name:$('#s_pn').val(),parent_phone:$('#s_ph').val(),parent_email:$('#s_em').val(),phone:$('#s_sph').val(),email:$('#s_sem').val(),create_fee:$('#s_fee').is(':checked')?1:0,capacity_override:$('#s_capacity_override').is(':checked')?1:0},()=>setTimeout(()=>location.reload(),900),showStudentErrors));
$('#rmS').click(async()=>{if(!sel().length)return toast('Select students first',true);if(await confirmAction('Remove '+sel().length+' student(s)?'))post(C+'/students/remove',{ids:sel()},()=>location.reload())});
$('#kBtn').click(()=>{if(!sel().length)return toast('Select students first',true);$('#kWho').text(sel().length+' student(s) selected');$('#kDlg')[0].showModal()});
$('.rs').click(function(){$('.rs').removeClass('on');$(this).addClass('on');$('#k_reason').val($(this).text())});
$('#saveK').click(()=>post(C+'/kudos',{ids:sel(),reason:$('#k_reason').val(),points:$('#k_pts').val(),send:$('#k_send').is(':checked')?1:0,channels:ch()},()=>{confetti();setTimeout(()=>location.reload(),1600)}));
$('#shBtn').click(async()=>{const chosen=sel();if(!chosen.length&&!(await confirmAction('Send portal links to every student in this class?')))return;post(C+'/portal/send',{ids:chosen,channels:ch()})});
// attendance
function updateAttendanceSelection(){
 const selected=$('.pick:checked').length,total=$('.pick').length;
 $('#attendanceSelectionCount').text(selected+' selected');
 $('#allA').prop('checked',total>0&&selected===total);
}
$('#allA').change(function(){$('.pick').prop('checked',this.checked);updateAttendanceSelection()});
$('.pick').change(updateAttendanceSelection);updateAttendanceSelection();
$('.attendance-select-cell').on('click',function(event){
 const checkbox=$('.pick[value='+$(this).data('student-id')+']');
 if(event.target===checkbox[0])return;
 checkbox.prop('checked',!checkbox.prop('checked')).trigger('change');
});
function sum(){const n=s=>$('.att[value='+s+']:checked').length,t=$('.pick').length||1;$('#cP').text(n('present'));$('#cA').text(n('absent'));$('#cL').text(n('late'));$('#cV').text(n('leave'));$('#barP').css('width',Math.round((n('present')+n('late'))*100/t)+'%')}
function attendanceValues(){const s={};$('.att:checked').each((i,e)=>s[$(e).data('id')]=e.value);return s}
let savedAttendance=JSON.stringify(attendanceValues()), attendanceDirty=false;
function updateAttendance(){attendanceDirty=JSON.stringify(attendanceValues())!==savedAttendance;sum();
 $('#attendanceStatus').text(attendanceDirty?'Unsaved changes · Select Save attendance to confirm.':'Attendance is up to date.')}
$('.att').on('change',updateAttendance);sum();
$('#markAllPresent').on('click',()=>{$('.att[value=present]').prop('checked',true);updateAttendance()});
$('#applyAttendanceBulk').click(()=>{
 const selected=$('.pick:checked'),status=$('#bulkAttendanceStatus').val();
 if(!selected.length)return toast('Select at least one student first.',true);
 if(!status)return toast('Choose Present or Absent first.',true);
 selected.each((i,checkbox)=>$('.att[data-id='+checkbox.value+'][value='+status+']').prop('checked',true));
 updateAttendance();
});
$('#adate').change(async function(){if(!this.value){this.value='{{ $date }}';return}if(attendanceDirty&&!(await confirmAction('Discard unsaved attendance changes?'))){this.value='{{ $date }}';return}location='?date='+this.value+'&term='+TQ+'#attendance'});
$('#saveA').click(()=>{const s=attendanceValues();if(!Object.keys(s).length)return toast('Mark at least one student first.',true);
 post(C+'/attendance',{date:'{{ $date }}',status:s},()=>{savedAttendance=JSON.stringify(s);updateAttendance()})});
const sendA=abs=>{if(attendanceDirty)return toast('Save attendance before sending updates.',true);post(C+'/attendance/send',{date:'{{ $date }}',channels:ch(),ids:ids('.pick'),absent_only:abs?1:0})};$('#sendA').click(()=>sendA(false));$('#sendAbs').click(()=>sendA(true));
// gradebook
$('#aBtn').click(()=>$('#aDlg')[0].showModal());
$('#aDlg form').on('submit',function(e){e.preventDefault();post(this.action,$(this).serialize(),r=>location.href=r.url)});
const GR=@json($gradeOn),L=p=>p>=90?'A+':p>=80?'A':p>=70?'B+':p>=60?'B':p>=50?'C':p>=40?'D':'F';
$('.mk').on('input',function(){const v=parseFloat(this.value),m=$(this).data('max');$(this).closest('tr').find('.pct').text(isNaN(v)?'–':Math.round(v*100/m)+'%'+(GR?' · '+L(Math.round(v*100/m)):''))});
@if($a)
let marksDirty=false;$('.mk').on('input',()=>marksDirty=true);
$('#saveM').click(()=>{const m={};$('.mk').each((i,e)=>m[$(e).data('id')]=e.value);post('/assessments/{{ $a->id }}/scores',{marks:m},()=>marksDirty=false)});
$('#sendM').click(()=>{if(marksDirty)return toast('Save marks before sending results.',true);post('/assessments/{{ $a->id }}/send',{channels:ch()})});
@endif
if(typeof window!=='undefined')window.addEventListener('beforeunload',e=>{
 if(attendanceDirty || (typeof marksDirty!=='undefined' && marksDirty)){e.preventDefault();e.returnValue=''}
});
</script>
@endpush
@endsection
