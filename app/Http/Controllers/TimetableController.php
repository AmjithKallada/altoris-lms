<?php
namespace App\Http\Controllers;
use App\Models\{Classroom, School, SchoolCalendarClosure, WeeklyTimetable};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Support\TimetableMessage;
use App\Services\Notifier;

class TimetableController extends Controller {
  public static function week(Request $r, bool $next = false): Carbon {
    $r->validate(['week' => 'nullable|date_format:Y-m-d']);
    return ($r->filled('week') ? Carbon::parse($r->input('week')) : now()->addWeeks($next ? 1 : 0))
      ->startOfWeek(Carbon::MONDAY)->startOfDay();
  }
  public static function display(Request $r, Classroom $classroom): array {
    $week = self::week($r);
    $schedule = $classroom->timetables()->whereDate('week_start', $week->toDateString())
      ->with(['slots.assignment.course', 'slots.assignment.teacher'])->first();
    $closures = SchoolCalendarClosure::where('school_id', $classroom->school_id)
      ->whereDate('date', '>=', $week->toDateString())
      ->whereDate('date', '<=', $week->copy()->addDays(6)->toDateString())
      ->get()->keyBy(fn ($closure) => $closure->date->toDateString());
    if (auth()->user()->role === 'teacher' && $classroom->teacher_id != auth()->id() && $schedule?->status !== 'published') $schedule = null;
    $canEdit = ($r->user()->role === 'admin' || $classroom->teacher_id == $r->user()->id) && now()->lt($week);
    $canPlan = auth()->user()->role === 'admin' || $classroom->teacher_id == auth()->id();
    $message = $schedule?->status === 'published' ? TimetableMessage::text($classroom, $schedule) : null;
    return ['week' => $week, 'schedule' => $schedule, 'closures' => $closures,
      'canEditSchedule' => $canEdit, 'canPlanSchedule' => $canPlan, 'timetableMessage' => $message];
  }
  public function send(Request $r, Classroom $classroom) {
    $classroom->authorizeAccess();
    $d = $r->validate(['week' => 'required|date_format:Y-m-d', 'channels' => 'required|array|min:1',
      'channels.*' => 'required|in:whatsapp,email,sms']);
    $week = self::week($r);
    $schedule = $classroom->timetables()->whereDate('week_start', $week->toDateString())
      ->where('status', 'published')->with(['slots.assignment.course', 'slots.assignment.teacher'])->firstOrFail();
    $enabled = array_values(array_intersect($d['channels'], \App\Models\School::current()->channels));
    if (!$enabled) throw ValidationException::withMessages(['channels' => 'Select an enabled notification channel.']);
    $message = TimetableMessage::text($classroom, $schedule);
    $sent = 0;
    foreach ($classroom->students()->get() as $student)
      $sent += Notifier::parent($student, 'Weekly timetable · '.$classroom->name, $message, $enabled, 'guardian');
    $result = $sent.' parent message(s) sent.';
    if ($problems = Notifier::problems()) $result .= ' '.$problems;
    return redirect('/classes/'.$classroom->id.'?week='.$week->toDateString().'#timetable')->with('ok', $result);
  }
  private function authorizeEditor(Classroom $classroom): void {
    $classroom->authorizeAccess();
  }
  public function edit(Request $r, Classroom $classroom) {
    $this->authorizeEditor($classroom);
    $week = self::week($r, true);
    abort_unless(now()->lt($week), 403, 'The timetable deadline has passed.');
    $schedule = $classroom->timetables()->whereDate('week_start', $week->toDateString())->with('slots')->first();
    $assignments = $classroom->assignments()->where('active', true)->with(['course', 'teacher'])->get();
    return view('classes.timetable-edit', compact('classroom', 'week', 'schedule', 'assignments'));
  }
  public function save(Request $r, Classroom $classroom) {
    $this->authorizeEditor($classroom);
    $d = $r->validate(['week' => 'required|date_format:Y-m-d', 'action' => 'required|in:draft,publish',
      'slots' => 'required|array|min:1|max:100', 'slots.*.assignment' => 'required|integer',
      'slots.*.day' => 'required|integer|between:1,7', 'slots.*.start' => 'required|date_format:H:i',
      'slots.*.end' => 'required|date_format:H:i']);
    $week = self::week($r);
    if ($week->toDateString() !== $d['week']) throw ValidationException::withMessages(['week' => 'Select a Monday as the week start.']);
    DB::transaction(function () use ($classroom, $d, $week) {
      School::whereKey(auth()->user()->school_id)->lockForUpdate()->firstOrFail();
      if (!now()->lt($week)) throw ValidationException::withMessages(['week' => 'The previous week has ended. This timetable is locked.']);
      $assignments = $classroom->assignments()->where('active', true)->with(['course', 'teacher'])->get()->keyBy('id');
      $schedule = $classroom->timetables()->whereDate('week_start', $week->toDateString())->first();
      if ($schedule?->status === 'published' && $d['action'] === 'draft')
        throw ValidationException::withMessages(['action' => 'A published timetable must be saved as published.']);
      $other = DB::table('timetable_slots as s')->join('weekly_timetables as w', 'w.id', '=', 's.weekly_timetable_id')
        ->join('class_course_assignments as a', 'a.id', '=', 's.assignment_id')
        ->where('w.school_id', auth()->user()->school_id)->whereDate('w.week_start', $week->toDateString())
        ->where('w.classroom_id', '!=', $classroom->id)->get(['s.day', 's.starts_at', 's.ends_at', 'a.teacher_id']);
      $seen = [];
      foreach ($d['slots'] as $slot) {
        $a = $assignments->get($slot['assignment']);
        if (!$a || !$a->course?->active || $a->teacher?->role !== 'teacher')
          throw ValidationException::withMessages(['slots' => 'Choose an active subject assignment for this class.']);
        if ($slot['start'] >= $slot['end']) throw ValidationException::withMessages(['slots' => 'Each end time must be after its start time.']);
        foreach ($seen as $s) {
          if ($s['day'] == $slot['day'] && $s['start'] < $slot['end'] && $s['end'] > $slot['start'])
            throw ValidationException::withMessages(['slots' => 'Two periods overlap in this class.']);
        }
        foreach ($other as $s) {
          if ($s->teacher_id == $a->teacher_id && $s->day == $slot['day'] &&
            substr($s->starts_at, 0, 5) < $slot['end'] && substr($s->ends_at, 0, 5) > $slot['start'])
            throw ValidationException::withMessages(['slots' => 'A teacher is already scheduled in another class at that time.']);
        }
        $seen[] = $slot;
      }
      $schedule ??= $classroom->timetables()->make(['week_start' => $week->toDateString()]);
      $schedule->fill([
        'status' => $d['action'] === 'publish' ? 'published' : 'draft',
        'published_at' => $d['action'] === 'publish' ? ($schedule->published_at ?? now()) : null,
      ]);
      $schedule->save();
      $schedule->slots()->delete();
      $schedule->slots()->createMany(array_map(fn ($s) => ['assignment_id' => $s['assignment'], 'day' => $s['day'],
        'starts_at' => $s['start'], 'ends_at' => $s['end']], $d['slots']));
    });
    return redirect('/classes/'.$classroom->id.'?week='.$week->toDateString().'#timetable')->with('ok', 'Timetable saved.');
  }
}
