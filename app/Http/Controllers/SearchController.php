<?php
namespace App\Http\Controllers;

use App\Models\{Classroom, Student};
use Illuminate\Http\Request;

/** Feeds the Ctrl+K command palette. */
class SearchController extends Controller {
  public function index(Request $r) {
    $r->validate(['q' => 'nullable|string|max:100']);
    $u = auth()->user(); $q = trim((string) $r->query('q'));
    if (mb_strlen($q) < 2 || $u->role === 'superadmin') return response()->json(['classes' => [], 'students' => []]);
    $mine = Classroom::visibleTo($u);
    $classes = $u->role === 'accountant' ? collect() : (clone $mine)->where('name', 'like', "%$q%")->take(5)->get(['id', 'name']);
    $ids = (clone $mine)->pluck('id');
    $students = Student::with('classroom:id,name')->whereIn('classroom_id', $ids)
      ->where(fn($w) => $w->where('name', 'like', "%$q%")->orWhere('roll_no', $q))->orderBy('name')->take(8)->get();
    return response()->json([
      'classes' => $classes->map(fn($c) => ['t' => $c->name, 'u' => "/classes/{$c->id}", 'i' => 'class'])->values(),
      'students' => $students->map(fn($s) => ['t' => $s->name, 'av' => mb_substr($s->name, 0, 1), 's' => $s->classroom->name ?? '',
        'u' => $u->role === 'accountant' ? '/fees?q='.urlencode($s->name) : "/classes/{$s->classroom_id}#people"])->values(),
    ]);
  }
}
