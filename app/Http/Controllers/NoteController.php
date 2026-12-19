<?php
namespace App\Http\Controllers;

use App\Models\{Classroom, Note, Student};
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NoteController extends Controller {
  public function store(Request $r, Classroom $classroom) {
    $classroom->authorizeAccess();
    $d = $r->validate([
      'type' => 'required|in:homework,note', 'title' => 'required', 'body' => 'nullable',
      'due_date' => 'nullable|date', 'student_id' => 'nullable|exists:students,id',
      'student_ids' => 'sometimes|array', 'student_ids.*' => 'required|integer|distinct|exists:students,id',
      'term_id' => 'nullable|exists:terms,id',
    ]);
    $studentIds = $d['student_ids'] ?? [];
    if (!$studentIds && !empty($d['student_id'])) $studentIds = [$d['student_id']];
    if ($studentIds) abort_unless($classroom->students()->whereIn('id', $studentIds)->count() === count($studentIds), 422, 'Student does not belong to this class.');
    if (!empty($d['term_id'])) abort_unless($classroom->terms()->whereKey($d['term_id'])->exists(), 422, 'Term does not belong to this class.');
    unset($d['student_id'], $d['student_ids']);
    $notes = DB::transaction(fn () => collect($studentIds ?: [null])->map(
      fn ($studentId) => $classroom->notes()->create($d + ['student_id' => $studentId])
    ));
    $msg = 'Saved';
    if ($r->boolean('send')) {
      $sent = 0;
      foreach ($notes as $note) $sent += $this->dispatchNoteMessages($note, $r->input('channels', []));
      $msg = "Saved, $sent message(s) sent";
    }
    return response()->json(['msg' => $msg]);
  }
  public function destroy(Note $note) {
    Classroom::findOrFail($note->classroom_id)->authorizeAccess();
    $note->delete();
    return response()->json(['msg' => 'Note deleted']);
  }
  public function send(Request $r, Note $note) {
    Classroom::findOrFail($note->classroom_id)->authorizeAccess();
    return response()->json(['msg' => $this->dispatchNote($note, $r->input('channels', []))]);
  }
  private function dispatchNote(Note $n, array $ch): string {
    $cnt = $this->dispatchNoteMessages($n, $ch);
    return "Saved, $cnt message(s) sent";
  }
  private function dispatchNoteMessages(Note $n, array $ch): int {
    $students = $n->student_id ? Student::where('id', $n->student_id)->get() : Student::where('classroom_id', $n->classroom_id)->get();
    $label = $n->type === 'homework' ? 'Homework' : 'Note';
    return Notifier::many($students, fn($s) => "[$label] {$n->title}: {$n->body}".($n->due_date ? " (Due: {$n->due_date})" : '')." - for {$s->name}", $ch, "$label: {$n->title}");
  }
}
