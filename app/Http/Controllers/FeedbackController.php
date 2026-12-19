<?php
namespace App\Http\Controllers;

use App\Models\{Classroom, CompanyTicket, CompanyActivity};
use App\Support\FeedbackTypes;
use App\Services\PlatformCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FeedbackController extends Controller {
  public function index(Request $r) {
    $u = $r->user();
    $classId = $r->query('classroom');
    if ($u->role === 'teacher' && $classId === null) return redirect('/classes');
    $classes = Classroom::visibleTo($u)->orderBy('name')->get(['id', 'name']);
    if ($classId !== null && (!is_scalar($classId) || !$classes->contains('id', $classId))) abort(404);
    $tickets = CompanyTicket::with(['classroom', 'replies.author'])->where('school_id', $u->school_id)
      ->when($u->role === 'teacher', fn($q) => $q->whereIn('classroom_id', $classes->pluck('id')))
      ->when($classId !== null, fn($q) => $q->where('classroom_id', $classId))
      ->latest('id')->paginate(20)->withQueryString();
    return view('feedback.index', compact('tickets', 'classes', 'classId') + ['types' => FeedbackTypes::LABELS]);
  }
  public function store(Request $r) {
    $u = $r->user();
    $d = $r->validate(['classroom_id' => ['nullable', 'integer', Rule::exists('classrooms', 'id')->where('school_id', $u->school_id)],
      'type' => ['required', Rule::in(array_keys(FeedbackTypes::LABELS))],
      'subject' => 'required|string|max:160', 'details' => 'required|string|max:5000']);
    if ($u->role === 'teacher' && empty($d['classroom_id'])) abort(403);
    if (!empty($d['classroom_id'])) Classroom::findOrFail($d['classroom_id'])->authorizeView();
    DB::transaction(function () use ($d, $u) {
      $ticket = CompanyTicket::create($d + ['school_id' => $u->school_id, 'created_by' => $u->id, 'status' => 'open']);
      CompanyActivity::log('ticket.created', 'Institution feedback logged: '.$ticket->subject, 'ticket', $ticket->id);
      PlatformCache::clear();
    });
    $url = $r->boolean('from_class') && !empty($d['classroom_id'])
      ? '/classes/'.$d['classroom_id'].'#feedback'
      : '/feedback'.(!empty($d['classroom_id']) ? '?classroom='.$d['classroom_id'] : '');
    return redirect($url)->with('ok', 'Feedback submitted to the support team.');
  }
}
