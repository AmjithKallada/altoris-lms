<?php
namespace App\Http\Controllers;

use App\Models\{Classroom, Note, Student};
use App\Services\Notifier;
use Illuminate\Http\Request;

class NoteController extends Controller {
  public function store(Request $r, Classroom $classroom) {
    $classroom->authorizeAccess();
    $d = $r->validate(['type' => 'required|in:homework,note', 'title' => 'required', 'body' => 'nullable', 'due_date' => 'nullable|date', 'student_id' => 'nullable|exists:students,id', 'term_id' => 'nullable|exists:terms,id']);
    if (!empty($d['student_id'])) abort_unless($classroom->students()->whereKey($d['student_id'])->exists(), 422, 'Student does not belong to this class.');
    if (!empty($d['term_id'])) abort_unless($classroom->terms()->whereKey($d['term_id'])->exists(), 422, 'Term does not belong to this class.');
    $note = $classroom->notes()->create($d);
    $msg = $r->boolean('send') ? $this->dispatchNote($note, $r->input('channels', [])) : 'Saved';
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
    $students = $n->student_id ? Student::where('id', $n->student_id)->get() : Student::where('classroom_id', $n->classroom_id)->get();
    $label = $n->type === 'homework' ? 'Homework' : 'Note';
    $cnt = Notifier::many($students, fn($s) => "[$label] {$n->title}: {$n->body}".($n->due_date ? " (Due: {$n->due_date})" : '')." - for {$s->name}", $ch, "$label: {$n->title}");
    return "Saved, $cnt message(s) sent";
  }
}
