<?php
namespace App\Http\Controllers;
use App\Models\{ClassCourseAssignment, Classroom, Course, School, User, WeeklyTimetable};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicController extends Controller {
  private function lockSchool(): void { School::whereKey(auth()->user()->school_id)->lockForUpdate()->firstOrFail(); }
  public function courses() {
    return view('courses.index', ['courses' => Course::withCount(['assignments'])->orderBy('name')->paginate(30)]);
  }
  public function saveCourse(Request $r, ?Course $course = null) {
    $school = auth()->user()->school_id;
    $d = $r->validate(['name' => ['required', 'string', 'max:120', Rule::unique('courses', 'name')->where('school_id', $school)->ignore($course?->id)],
      'code' => 'nullable|string|max:30', 'active' => 'required|boolean']);
    DB::transaction(function () use ($course, $d) {
      $this->lockSchool();
      if ($course && !$d['active'] && ClassCourseAssignment::where('course_id', $course->id)->where('active', true)->exists())
        throw ValidationException::withMessages(['active' => 'Remove active class assignments before archiving this course.']);
      if ($course) $course->update($d); else Course::create($d);
    });
    return back()->with('ok', 'Course saved.');
  }
  public function classTeacher(Request $r, Classroom $classroom) {
    $d = $r->validate(['teacher_id' => ['nullable', Rule::exists('users', 'id')->where('school_id', auth()->user()->school_id)->where('role', 'teacher')]]);
    $classroom->update(['teacher_id' => $d['teacher_id'] ?? null]);
    return back()->with('ok', 'Class teacher updated.');
  }
  public function assign(Request $r, Classroom $classroom) {
    $school = auth()->user()->school_id;
    $d = $r->validate(['course_id' => ['required', Rule::exists('courses', 'id')->where('school_id', $school)->where('active', true)],
      'teacher_id' => ['required', Rule::exists('users', 'id')->where('school_id', $school)->where('role', 'teacher')]]);
    DB::transaction(function () use ($classroom, $d) {
      $this->lockSchool();
      if (!Course::whereKey($d['course_id'])->where('active', true)->exists()) throw ValidationException::withMessages(['course_id' => 'Course is archived.']);
      $classroom->assignments()->updateOrCreate($d, ['active' => true]);
    });
    return back()->with('ok', 'Subject teacher assigned.');
  }
  public function unassign(Classroom $classroom, ClassCourseAssignment $assignment) {
    abort_unless($assignment->classroom_id == $classroom->id, 404);
    DB::transaction(function () use ($assignment) {
      $this->lockSchool();
      if ($assignment->slots()->whereHas('timetable', fn ($q) => $q->whereDate('week_start', '>=', now()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString()))->exists())
        throw ValidationException::withMessages(['assignment' => 'Remove this assignment from current or future timetables first.']);
      $assignment->update(['active' => false]);
    });
    return back()->with('ok', 'Subject assignment removed.');
  }
  public function classSetup(Classroom $classroom): array {
    return ['teachers' => User::where('school_id', auth()->user()->school_id)->where('role', 'teacher')->orderBy('name')->get(),
      'courses' => Course::where('active', true)->orderBy('name')->get(),
      'assignments' => $classroom->assignments()->where('active', true)->with(['course', 'teacher'])->get()];
  }
}
