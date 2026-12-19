<?php
namespace App\Http\Controllers;

use App\Models\{Assessment, Attendance, Classroom, Fee, Kudo, Note, School, Score, Student};
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class PortalController extends Controller {
  /** Public, signed "parent portal": one link showing everything about one child. */
  public function show(string $student) {
    $student = Student::withoutGlobalScope('school')->findOrFail($student);
    request()->attributes->set('public_school_id', $student->school_id);
    $att = Attendance::where('student_id', $student->id)->where('date', '>=', today()->subDays(60))->orderByDesc('date')->get();
    $school = School::find($student->school_id);
    $streak = \App\Services\Streak::calc($att, (int) $school->streak_grace);
    $scores = Score::where('student_id', $student->id)->whereNotNull('marks')->latest()->take(8)->get();
    return view('portal', [
      'student' => $student, 'school' => $school,
      'class' => Classroom::withoutGlobalScopes()->find($student->classroom_id),
      'att' => $att->take(14)->reverse()->values(), 'streak' => $streak,
      'pct' => $att->count() ? round($att->whereIn('status', ['present', 'late'])->count() * 100 / $att->count()) : null,
      'scores' => $scores, 'asm' => Assessment::withoutGlobalScopes()->whereIn('id', $scores->pluck('assessment_id'))->get()->keyBy('id'),
      'homework' => Note::where('classroom_id', $student->classroom_id)->where('type', 'homework')
        ->where(fn($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))->latest()->take(5)->get(),
      'kudos' => Kudo::where('student_id', $student->id)->latest()->take(5)->get(),
      'stars' => Kudo::where('student_id', $student->id)->where('created_at', '>=', now()->startOfMonth())->sum('points'),
      'notices' => \App\Support\Ann::forPortal($school)->take(3)->get(),
      'fees' => Fee::with('payments')->where('student_id', $student->id)->get(),
    ]);
  }

  public function send(Request $r, Classroom $classroom) {
    $classroom->authorizeAccess();
    $students = Student::where('classroom_id', $classroom->id)->when($r->filled('ids'), fn($q) => $q->whereIn('id', $r->ids))->get();
    $n = Notifier::many($students, fn($s) => "Track {$s->name}'s attendance, marks, homework, stars & fees in one place: ".URL::signedRoute('portal', $s),
      $r->input('channels', []), 'Parent portal');
    return response()->json(['msg' => "Portal link sent · $n message(s)"]);
  }
}
