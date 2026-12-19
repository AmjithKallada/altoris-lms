<?php
namespace App\Http\Controllers;

use App\Models\{Assessment, Classroom, Fee, Note, Term};
use App\Services\Billing;
use Illuminate\Http\Request;

class TermController extends Controller {
  public function store(Request $r, Classroom $classroom) {
    $classroom->authorizeAccess();
    $d = $r->validate(['name' => 'required|max:60', 'starts_on' => 'nullable|date', 'ends_on' => 'nullable|date|after_or_equal:starts_on']);
    $first = !$classroom->terms()->exists();
    $t = $classroom->terms()->create($d);
    if ($first) { // existing notes / tests belong to the first term
      Note::where('classroom_id', $classroom->id)->whereNull('term_id')->update(['term_id' => $t->id]);
      Assessment::where('classroom_id', $classroom->id)->whereNull('term_id')->update(['term_id' => $t->id]);
      Fee::where('classroom_id', $classroom->id)->whereNull('term_id')->update(['term_id' => $t->id]);
    }
    $billed = 0;
    if ($r->boolean('bill')) foreach ($classroom->students as $s) if (Billing::bill($s, $t)) $billed++;
    return response()->json(['msg' => "“{$t->name}” created".($r->boolean('bill') ? " · $billed student(s) billed" : ''), 'id' => $t->id]);
  }
  public function destroy(Term $term) {
    Classroom::findOrFail($term->classroom_id)->authorizeAccess();
    Note::where('term_id', $term->id)->update(['term_id' => null]);
    Assessment::where('term_id', $term->id)->update(['term_id' => null]);
    Fee::where('term_id', $term->id)->update(['term_id' => null]);
    $term->delete();
    return response()->json(['msg' => 'Deleted (its notes and tests are kept under “All”)']);
  }
}
