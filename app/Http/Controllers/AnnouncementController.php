<?php
namespace App\Http\Controllers;

use App\Models\{Announcement, AnnouncementRead, School, Student, User};
use App\Services\Notifier;
use App\Support\Ann;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AnnouncementController extends Controller {
  public function index() {
    $u = auth()->user(); $super = $u->role === 'superadmin'; $mgr = $super || $u->role === 'admin';
    $feed = Ann::forStaff($u)->with('school')->take(40)->get();
    $readIds = AnnouncementRead::where('user_id', $u->id)->pluck('announcement_id');
    $unread = $feed->pluck('id')->diff($readIds)->values()->all();
    foreach ($unread as $id) AnnouncementRead::firstOrCreate(['announcement_id' => $id, 'user_id' => $u->id]);
    return view('announcements.index', [
      'feed' => $feed, 'unread' => $unread, 'mgr' => $mgr, 'counts' => $mgr ? $this->counts($u) : [],
      'sent' => $mgr ? Announcement::where('school_id', $super ? null : $u->school_id)->latest()->take(30)->get() : collect(),
    ]);
  }

  public function store(Request $r) {
    $u = auth()->user(); $super = $u->role === 'superadmin';
    $d = $r->validate(['title' => 'required|max:120', 'body' => 'required|max:2000', 'type' => 'required|in:info,important,maintenance',
      'audience' => 'required|in:'.($super ? 'admins,staff,students,everyone' : 'staff,students,everyone'),
      'expires_on' => 'nullable|date|after_or_equal:today', 'institution_type' => 'nullable|in:school,college,tuition']);
    $a = Announcement::create(['school_id' => $super ? null : $u->school_id, 'user_id' => $u->id, 'pinned' => $r->boolean('pinned'),
      'institution_type' => $super ? ($d['institution_type'] ?? null) : null] + collect($d)->only(['title', 'body', 'type', 'audience', 'expires_on'])->all());

    $schools = $super ? School::where('active', true)->when($a->institution_type, fn($q, $t) => $q->where('institution_type', $t))->pluck('name', 'id')
                      : School::where('id', $u->school_id)->pluck('name', 'id');
    $nStaff = $nStu = 0;
    if ($r->boolean('email_staff') && $a->audience !== 'students') {
      $roles = $a->audience === 'admins' ? ['admin'] : ['admin', 'teacher', 'accountant'];
      foreach (User::whereIn('school_id', $schools->keys())->whereIn('role', $roles)->pluck('email')->unique() as $em) {
        try { Mail::raw($a->body."\n\n— ".($super ? 'The ALTIORA team' : $schools->first()), fn($m) => $m->to($em)->subject('📢 '.$a->title)); $nStaff++; } catch (\Throwable $e) {}
      }
    }
    if ($r->boolean('message_students') && in_array($a->audience, ['students', 'everyone'])) {
      $students = Student::withoutGlobalScope('school')->whereIn('school_id', $schools->keys())->get();
      $nStu = Notifier::many($students, fn($s) => "📢 {$a->title}: ".Str::limit($a->body, 300)." - ".($schools[$s->school_id] ?? ''), $r->input('channels', []), $a->title);
    }
    return response()->json(['msg' => 'Announcement posted'.($nStaff ? " · $nStaff email(s)" : '').($nStu ? " · $nStu message(s)" : '')]);
  }

  public function destroy(Announcement $announcement) {
    $u = auth()->user();
    abort_unless($u->role === 'superadmin' ? $announcement->school_id === null : $announcement->school_id == $u->school_id, 403);
    $announcement->reads()->delete(); $announcement->delete();
    return response()->json(['msg' => 'Announcement deleted']);
  }

  /** Lightweight check used by the bell: unread count + the latest unread announcements. */
  public function poll() {
    $u = auth()->user();
    if ($u->role === 'superadmin') return response()->json(['count' => 0, 'items' => []]);
    $q = Ann::unread($u);
    return response()->json(['count' => (clone $q)->count(), 'items' => $q->with('school')->take(6)->get()->map(fn($a) => [
      'id' => $a->id, 'title' => $a->title, 'type' => $a->type, 'from' => $a->school_id ? ($a->school->name ?? 'Your school') : 'ALTIORA', 'when' => $a->created_at->diffForHumans()])]);
  }
  public function readAll() {
    $u = auth()->user();
    foreach (Ann::unread($u)->pluck('id') as $id) AnnouncementRead::firstOrCreate(['announcement_id' => $id, 'user_id' => $u->id]);
    return response()->json(['msg' => 'All caught up']);
  }

  public function read(Announcement $announcement) {
    AnnouncementRead::firstOrCreate(['announcement_id' => $announcement->id, 'user_id' => auth()->id()]);
    return response()->json(['msg' => 'Dismissed']);
  }

  /** Recipient counts shown in the compose dialog, per institution type (super admin) or for the school. */
  private function counts($u): array {
    $users = User::whereNotNull('school_id')->whereIn('role', ['admin', 'teacher', 'accountant'])->get(['school_id', 'role']);
    $stu = Student::withoutGlobalScope('school')->selectRaw('school_id, count(*) c')->groupBy('school_id')->pluck('c', 'school_id');
    $calc = fn(array $ids) => ['admins' => $users->whereIn('school_id', $ids)->where('role', 'admin')->count(),
      'staff' => $users->whereIn('school_id', $ids)->count(), 'students' => (int) collect($ids)->sum(fn($i) => $stu[$i] ?? 0)];
    if ($u->role !== 'superadmin') return ['all' => $calc([$u->school_id])];
    $schools = School::where('active', true)->get(['id', 'institution_type']);
    $out = ['all' => $calc($schools->pluck('id')->all())];
    foreach (['school', 'college', 'tuition'] as $t) $out[$t] = $calc($schools->where('institution_type', $t)->pluck('id')->all());
    return $out;
  }
}
