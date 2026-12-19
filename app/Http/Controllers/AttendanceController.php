<?php
namespace App\Http\Controllers;

use App\Models\{Attendance, Classroom, Student};
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller {
  public function save(Request $r, Classroom $classroom) {
    $classroom->authorizeAccess();
    $r->validate(['date' => 'required|date_format:Y-m-d', 'status' => 'required|array',
      'status.*' => 'required|in:present,absent,late,leave']);
    $ids = Student::where('classroom_id', $classroom->id)->pluck('id');
    foreach (array_keys($r->status) as $sid) {
      if (!$ids->contains($sid)) throw ValidationException::withMessages(['status' => 'A student does not belong to this class.']);
    }
    DB::transaction(function () use ($r, $classroom) {
    foreach ($r->status as $sid => $st) {
      Attendance::updateOrCreate(['student_id' => $sid, 'date' => $r->date], ['classroom_id' => $classroom->id, 'status' => $st]);
    }
    });
    return response()->json(['msg' => 'Attendance saved']);
  }
  /** Send to all parents, selected students, or absentees only. */
  public function send(Request $r, Classroom $classroom) {
    $classroom->authorizeAccess();
    $r->validate(['date' => 'required|date_format:Y-m-d', 'ids' => 'nullable|array', 'channels' => 'nullable|array']);
    $date = $r->input('date');
    $att = Attendance::where('classroom_id', $classroom->id)->whereDate('date', $date)->pluck('status', 'student_id');
    $q = Student::where('classroom_id', $classroom->id);
    if ($r->filled('ids')) $q->whereIn('id', $r->ids);
    if ($r->boolean('absent_only')) $q->whereIn('id', $att->filter(fn($s) => $s === 'absent')->keys());
    $n = Notifier::many($q->get(), fn($s) => "Attendance: {$s->name} was ".($att[$s->id] ?? 'not marked')." on $date. - {$classroom->name}",
      $r->input('channels', []), "Attendance $date");
    return response()->json(['msg' => "$n message(s) sent"]);
  }
}
