<?php
namespace App\Http\Controllers;

use App\Models\{Classroom, School, Student};
use App\Services\Billing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller {
  public function store(Request $r, Classroom $classroom) {
    $classroom->authorizeAccess();
    $d = $r->validate(['name' => 'required|string|max:255', 'roll_no' => 'nullable|string|max:255',
      'parent_name' => 'nullable|string|max:255', 'parent_phone' => 'nullable|string|max:20',
      'parent_email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:20', 'email' => 'nullable|email|max:255',
      'capacity_override' => 'nullable|boolean']);
    $capacityOverride = $r->boolean('capacity_override');
    unset($d['capacity_override']);
    abort_if($capacityOverride && !auth()->user()->isAdmin(), 403, 'Only a school admin can approve a class-capacity override.');
    $s = DB::transaction(function () use ($classroom, $d, $capacityOverride) {
      $classroom = Classroom::whereKey($classroom->id)->lockForUpdate()->firstOrFail();
      $school = School::whereKey(auth()->user()->school_id)->lockForUpdate()->firstOrFail();
      $cap = $school->package?->student_limit;
      if ($cap && Student::count() >= $cap) {
        throw ValidationException::withMessages(['name' => "Student limit ($cap) reached for your package. Ask the platform admin to upgrade."]);
      }
      if ($classroom->students()->count() >= $classroom->capacity && !$capacityOverride) {
        throw ValidationException::withMessages(['name' => 'This class has reached its capacity. A school admin must approve an override before adding another student.']);
      }
      return $classroom->students()->create($d);
    });
    $msg = 'Student added';
    // Bill the default term fee so the student appears in the payment table straight away.
    if ($r->boolean('create_fee')) {
      $fee = Billing::bill($s, Billing::termFor($classroom));
      $msg .= $fee ? ' · '.$fee->title.' ₹'.number_format($fee->amount).' added to payments' : ' · no fee set yet (see Settings) so nothing was billed';
    }
    return response()->json(['msg' => $msg]);
  }
  /** Remove selected students (soft delete, history is kept). */
  public function remove(Request $r, Classroom $classroom) {
    $classroom->authorizeAccess();
    $r->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer']);
    $n = Student::where('classroom_id', $classroom->id)->whereIn('id', $r->input('ids', []))->delete();
    return response()->json(['msg' => "$n student(s) removed"]);
  }
}
