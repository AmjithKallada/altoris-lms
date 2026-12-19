<?php
namespace App\Http\Controllers;

use App\Models\{Classroom, Kudo, Student};
use App\Services\Notifier;
use Illuminate\Http\Request;

class KudoController extends Controller {
  public function store(Request $r, Classroom $classroom) {
    $classroom->authorizeAccess();
    $d = $r->validate(['ids' => 'required|array|min:1', 'reason' => 'required|max:80', 'points' => 'required|integer|min:1|max:10']);
    $students = Student::where('classroom_id', $classroom->id)->whereIn('id', $d['ids'])->get();
    foreach ($students as $s) Kudo::create(['classroom_id' => $classroom->id, 'student_id' => $s->id, 'points' => $d['points'], 'reason' => $d['reason'], 'user_id' => auth()->id()]);
    $msg = $students->count().' student(s) earned +'.$d['points'].' ⭐';
    if ($r->boolean('send')) $msg .= ' · '.Notifier::many($students,
      fn($s) => "⭐ Great news! {$s->name} earned +{$d['points']} star(s) for: {$d['reason']}. Keep it up! - {$classroom->name}",
      $r->input('channels', []), 'Star update').' message(s) sent';
    return response()->json(['msg' => $msg]);
  }
}
