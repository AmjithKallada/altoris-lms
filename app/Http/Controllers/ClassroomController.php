<?php
namespace App\Http\Controllers;

use App\Models\{Attendance, Classroom, Kudo, Note, Score, User};
use Illuminate\Http\Request;

class ClassroomController extends Controller {
  public function index() {
    $u = auth()->user();
    $classes = Classroom::visibleTo($u)->withCount('students')->with('teacher')->get();
    return view('classes.index', ['classes' => $classes, 'teachers' => User::where('school_id', $u->school_id)->where('role', 'teacher')->orderBy('name')->get()]);
  }
  public function store(Request $r) {
    $d = $r->validate(['name' => 'required', 'capacity' => 'required|integer|min:1',
      'teacher_id' => ['nullable', \Illuminate\Validation\Rule::exists('users', 'id')->where('school_id', auth()->user()->school_id)->where('role', 'teacher')],
      'fee_amount' => 'nullable|numeric|min:0']);
    Classroom::create($d);
    return back();
  }
  public function updateCapacity(Request $r, Classroom $classroom) {
    $classroom->authorizeAccess();
    $minimum = max(1, $classroom->students()->count());
    $d = $r->validate(['capacity' => 'required|integer|min:'.$minimum]);
    $classroom->update($d);
    return back()->with('ok', 'Class capacity updated.');
  }
  public function show(Request $r, Classroom $classroom) {
    $classroom->authorizeView();
    $timetable = TimetableController::display($r, $classroom);
    $readOnly = auth()->user()->role === 'teacher' && $classroom->teacher_id != auth()->id();
    $setup = auth()->user()->isAdmin() ? app(AcademicController::class)->classSetup($classroom) : [];
    $r->validate(['date' => 'nullable|date_format:Y-m-d', 'term' => 'nullable|string', 'a' => 'nullable|integer', 'page' => 'nullable|integer|min:1']);
    $date = $r->query('date') ?: today()->toDateString();
    $students = $classroom->students()->orderBy('roll_no')->get();
    $att = Attendance::where('classroom_id', $classroom->id)->whereDate('date', $date)->pluck('status', 'student_id');
    // terms: ?term=<id> | all ; default = the term running today (else the latest)
    $terms = $classroom->terms()->orderBy('starts_on')->orderBy('id')->get();
    $tq = $r->query('term');
    $term = $tq === 'all' ? null : ($terms->firstWhere('id', $tq)
      ?? $terms->first(fn($t) => $t->starts_on && $t->starts_on->lte(today()) && (!$t->ends_on || $t->ends_on->gte(today()))) ?? $terms->last());
    $assessments = $classroom->assessments()->when($term, fn($q) => $q->where('term_id', $term->id))->latest('date')->get();
    $who = $r->query('who');
    $notes = Note::where('classroom_id', $classroom->id)->with(['student', 'term'])
      ->when($term, fn($q) => $q->where('term_id', $term->id))
      ->when($r->query('type'), fn($q, $v) => $q->where('type', $v))
      ->when($who === 'class', fn($q) => $q->whereNull('student_id'))
      ->when(is_numeric($who), fn($q) => $q->where('student_id', $who))
      ->when($r->query('q'), fn($q, $v) => $q->where(fn($w) => $w->where('title', 'like', "%$v%")->orWhere('body', 'like', "%$v%")))
      ->when($r->query('sort') === 'due', fn($q) => $q->orderByRaw('due_date is null')->orderBy('due_date'), fn($q) => $q->latest())
      ->paginate(10)->withQueryString();
    $a = $assessments->firstWhere('id', $r->query('a')) ?? $assessments->first();
    $scores = $a ? Score::where('assessment_id', $a->id)->pluck('marks', 'student_id') : collect();

    // streaks + attendance %
    $rec = Attendance::where('classroom_id', $classroom->id)->where('date', '>=', today()->subDays(60))->orderByDesc('date')->get()->groupBy('student_id');
    $gradeOn = \App\Models\School::current()->grade_scale === 'grades';
    $grace = (int) (\App\Models\School::current()->streak_grace ?? 2);
    $streak = []; $attPct = [];
    foreach ($students as $s) {
      $rows = $rec[$s->id] ?? collect();
      $streak[$s->id] = \App\Services\Streak::calc($rows, $grace);
      $attPct[$s->id] = $rows->count() ? round($rows->whereIn('status', ['present', 'late'])->count() * 100 / $rows->count()) : null;
    }
    // overall average %
    $max = $assessments->pluck('max_marks', 'id');
    $avg = Score::whereIn('assessment_id', $assessments->pluck('id'))->whereNotNull('marks')->get()->groupBy('student_id')
      ->map(fn($g) => round($g->avg(fn($x) => $x->marks * 100 / $max[$x->assessment_id])));
    // stars this month
    $stars = Kudo::where('classroom_id', $classroom->id)->where('created_at', '>=', now()->startOfMonth())->selectRaw('student_id, sum(points) as p')->groupBy('student_id')->pluck('p', 'student_id');
    $board = $students->filter(fn($s) => ($stars[$s->id] ?? 0) > 0)->sortByDesc(fn($s) => $stars[$s->id])->take(5);
    // mixed stream: posts + star moments
    $feed = Note::where('classroom_id', $classroom->id)->with('student')->latest()->take(6)->get()
      ->concat(Kudo::where('classroom_id', $classroom->id)->with('student')->latest()->take(10)->get())->sortByDesc('created_at')->take(12);
    $upcoming = Note::where('classroom_id', $classroom->id)->where('type', 'homework')->whereDate('due_date', '>=', today())->orderBy('due_date')->take(5)->get();
    $todayRows = Attendance::where('classroom_id', $classroom->id)->whereDate('date', today())->get();
    $todayPct = $todayRows->count() ? round($todayRows->whereIn('status', ['present', 'late'])->count() * 100 / $todayRows->count()) : null;
    $tickets = \App\Models\CompanyTicket::with('replies.author')->where('school_id', $classroom->school_id)
      ->where('classroom_id', $classroom->id)->latest('id')->paginate(10, ['*'], 'feedback_page')->withQueryString();
    $feedbackTypes = \App\Support\FeedbackTypes::LABELS;
    if ($readOnly) {
      $ownAssignments = $classroom->assignments()->where('active', true)->where('teacher_id', auth()->id())->with('course')->get();
      $allScores = Score::whereIn('assessment_id', $assessments->pluck('id'))->get()
        ->groupBy('assessment_id')->map(fn($rows) => $rows->keyBy('student_id'));
      return view('classes.subject', compact('classroom', 'ownAssignments', 'date', 'students', 'att', 'assessments',
        'a', 'scores', 'allScores', 'avg', 'feed', 'upcoming', 'todayPct', 'notes', 'tickets', 'feedbackTypes') + $timetable);
    }
    return view('classes.show', compact('classroom', 'date', 'students', 'att', 'assessments', 'a', 'scores', 'streak', 'attPct', 'avg', 'stars', 'board', 'feed', 'upcoming', 'todayPct', 'grace', 'gradeOn', 'terms', 'term', 'notes', 'tickets', 'feedbackTypes') + $timetable + $setup);
  }
}
