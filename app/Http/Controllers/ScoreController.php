<?php
namespace App\Http\Controllers;

use App\Models\{Assessment, Classroom, Score, Student};
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScoreController extends Controller {
  public function create(Request $r, Classroom $classroom) {
    $classroom->authorizeAccess();
    $d = $r->validate(['title' => 'required', 'type' => 'required|in:test,viva', 'max_marks' => 'required|numeric|min:1', 'date' => 'required|date', 'term_id' => 'nullable|exists:terms,id']);
    if (!empty($d['term_id'])) abort_unless($classroom->terms()->whereKey($d['term_id'])->exists(), 422, 'Term does not belong to this class.');
    $a = $classroom->assessments()->create($d);
    $url = "/classes/{$classroom->id}?a={$a->id}&term=".($a->term_id ?: 'all')."#gradebook";
    return $r->expectsJson() ? response()->json(['msg' => 'Test created', 'url' => $url]) : redirect($url);
  }
  public function save(Request $r, Assessment $assessment) {
    $assessment->classroom->authorizeAccess();
    $r->validate(['marks' => 'required|array', 'marks.*' => 'nullable|numeric|min:0|max:'.$assessment->max_marks]);
    $ids = Student::where('classroom_id', $assessment->classroom_id)->pluck('id')->map(fn($id) => (string) $id);
    foreach (array_keys($r->input('marks')) as $id) abort_unless($ids->contains((string) $id), 422);
    DB::transaction(function () use ($r, $assessment) {
    foreach ($r->input('marks', []) as $sid => $m) {
      if ($m === '' || $m === null) {
        Score::where('assessment_id', $assessment->id)->where('student_id', $sid)->delete();
        continue;
      }
      Score::updateOrCreate(['assessment_id' => $assessment->id, 'student_id' => $sid], ['marks' => min((float)$m, $assessment->max_marks)]);
    }
    });
    return response()->json(['msg' => 'Marks saved']);
  }
  public function send(Request $r, Assessment $assessment) {
    $assessment->classroom->authorizeAccess();
    $sc = Score::where('assessment_id', $assessment->id)->pluck('marks', 'student_id');
    $students = Student::where('classroom_id', $assessment->classroom_id)->when($r->filled('ids'), fn($q) => $q->whereIn('id', $r->ids))->get();
    $n = Notifier::many($students, fn($s) => "{$s->name} scored ".($sc[$s->id] ?? '-')."/{$assessment->max_marks} in {$assessment->title} ({$assessment->type}).",
      $r->input('channels', []), "Result: {$assessment->title}");
    return response()->json(['msg' => "$n message(s) sent"]);
  }
}
